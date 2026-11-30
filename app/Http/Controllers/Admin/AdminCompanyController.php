<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CompanyVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectCompanyRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminCompanyController extends Controller
{
    public function index(Request $request): View
    {
        $query = Company::with('user')->withCount('jobListings')->latest();

        if ($status = $request->input('status')) {
            $statusEnum = CompanyVerificationStatus::tryFrom($status);
            if ($statusEnum) {
                $query->where('verification_status', $statusEnum);
            }
        }

        if ($search = $request->input('q')) {
            $pattern = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($pattern) {
                $q->whereRaw('LOWER(name) LIKE ?', [$pattern])
                    ->orWhereRaw('LOWER(COALESCE(nib_number, \'\')) LIKE ?', [$pattern])
                    ->orWhereHas('user', fn ($uq) => $uq->whereRaw('LOWER(email) LIKE ?', [$pattern]));
            });
        }

        $companies = $query->paginate(15)->withQueryString();

        $totalCount = Company::count();
        $pendingCount = Company::where('verification_status', CompanyVerificationStatus::Pending)->count();
        $verifiedCount = Company::where('verification_status', CompanyVerificationStatus::Verified)->count();
        $rejectedCount = Company::where('verification_status', CompanyVerificationStatus::Rejected)->count();

        return view('admin.companies.index', compact(
            'companies',
            'totalCount',
            'pendingCount',
            'verifiedCount',
            'rejectedCount'
        ));
    }

    public function show(Company $company): View
    {
        $company->load(['user', 'jobListings.category']);

        return view('admin.companies.show', compact('company'));
    }

    public function verify(Company $company): RedirectResponse
    {
        $company->verification_status = CompanyVerificationStatus::Verified;
        $company->verified_at = now();
        $company->verification_note = null;
        $company->save();

        ActivityLog::record(
            'verify_company',
            "Memverifikasi perusahaan {$company->name}",
            $company,
        );

        return back()->with('status', "Perusahaan {$company->name} berhasil diverifikasi.");
    }

    public function reject(RejectCompanyRequest $request, Company $company): RedirectResponse
    {
        $note = $request->validated()['verification_note'];

        $company->verification_status = CompanyVerificationStatus::Rejected;
        $company->verified_at = null;
        $company->verification_note = $note;
        $company->save();

        ActivityLog::record(
            'reject_company',
            "Menolak perusahaan {$company->name}: {$note}",
            $company,
        );

        return back()->with('status', "Perusahaan {$company->name} telah ditolak.");
    }

    public function reopen(Company $company): RedirectResponse
    {
        $company->verification_status = CompanyVerificationStatus::Pending;
        $company->verified_at = null;
        $company->verification_note = null;
        $company->save();

        ActivityLog::record(
            'reopen_company',
            "Mengembalikan status verifikasi {$company->name} ke Menunggu",
            $company,
        );

        return back()->with('status', "Status perusahaan {$company->name} dikembalikan ke antrean menunggu.");
    }

    public function downloadNib(Company $company): StreamedResponse
    {
        abort_if(
            ! $company->nib_path || ! Storage::disk('local')->exists($company->nib_path),
            404,
            'Berkas NIB tidak ditemukan di penyimpanan.'
        );

        $extension = pathinfo($company->nib_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'NIB-'.Str::slug($company->name).'.'.$extension;

        return Storage::disk('local')->download($company->nib_path, $filename);
    }

    public function destroy(Company $company): RedirectResponse
    {
        $name = $company->name;
        $companyId = $company->id;

        if ($company->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            Storage::disk('public')->delete($company->logo_path);
        }

        if ($company->nib_path && Storage::disk('local')->exists($company->nib_path)) {
            Storage::disk('local')->delete($company->nib_path);
        }

        $company->delete();

        ActivityLog::record(
            'delete_company',
            "Menghapus perusahaan {$name} (#{$companyId})",
        );

        return redirect()->route('admin.companies.index')
            ->with('status', "Perusahaan {$name} berhasil dihapus.");
    }
}
