<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\CompanyVerificationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruiter\UpdateCompanyProfileRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Services\FileStorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RecruiterCompanyController extends Controller
{
    public function edit(Request $request): View
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('view', $company);

        return view('recruiter.company.edit', [
            'company' => $company,
        ]);
    }

    public function update(UpdateCompanyProfileRequest $request, FileStorageService $fileStorage): RedirectResponse
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('update', $company);

        $validated = $request->validated();
        $oldName = $company->name;
        $oldLogoPath = $company->logo_path;
        $oldNibPath = $company->nib_path;
        $newLogoPath = null;
        $newNibPath = null;

        $company->fill([
            'name' => trim((string) $validated['name']),
            'industry' => $validated['industry'] ?? null,
            'location' => $validated['location'] ?? null,
            'address' => $validated['address'] ?? null,
            'website' => $validated['website'] ?? null,
            'employee_range' => $validated['employee_range'] ?? null,
            'founded_year' => $validated['founded_year'] ?? null,
            'description' => $validated['description'] ?? null,
            'nib_number' => $validated['nib_number'] ?? null,
            'npwp_number' => $validated['npwp_number'] ?? null,
        ]);

        if ($company->name !== $oldName) {
            $company->slug = $this->generateUniqueSlug($company->name, $company->id);
        }

        try {
            if ($request->hasFile('logo')) {
                $newLogoPath = $fileStorage->storePublic(
                    $request->file('logo'),
                    'companies/logos',
                    FileStorageService::IMAGE_MIME_TYPES,
                );
                $company->logo_path = $newLogoPath;
            }

            if ($request->hasFile('nib_document')) {
                $newNibPath = $fileStorage->storePrivate(
                    $request->file('nib_document'),
                    'private/companies/nib',
                    FileStorageService::IMAGE_DOCUMENT_MIME_TYPES,
                );
                $company->nib_path = $newNibPath;
            }

            if ($company->isRejected() && $request->boolean('resubmit_verification')) {
                $company->verification_status = CompanyVerificationStatus::Pending;
                $company->verification_note = null;
            }

            $company->save();
        } catch (Throwable $exception) {
            $fileStorage->deletePublic($newLogoPath);
            $fileStorage->deletePrivate($newNibPath);
            throw $exception;
        }

        if ($oldLogoPath !== $company->logo_path) {
            $fileStorage->deletePublic($oldLogoPath);
        }
        if ($oldNibPath !== $company->nib_path) {
            $fileStorage->deletePrivate($oldNibPath);
        }

        $log = new ActivityLog;
        $log->fill([
            'action' => 'company.updated',
            'description' => 'Memperbarui profil perusahaan '.$company->name,
            'subject_type' => Company::class,
            'subject_id' => $company->id,
        ]);
        $log->user_id = $request->user()->id;
        $log->save();

        return redirect()
            ->route('recruiter.company.edit')
            ->with('status', 'Profil perusahaan berhasil diperbarui.');
    }

    public function destroyLogo(Request $request, FileStorageService $fileStorage): RedirectResponse
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('update', $company);

        $logoPath = $company->logo_path;
        $company->logo_path = null;
        $company->save();
        $fileStorage->deletePublic($logoPath);

        return redirect()
            ->route('recruiter.company.edit')
            ->with('status', 'Logo perusahaan berhasil dihapus.');
    }

    public function downloadNib(Request $request, FileStorageService $fileStorage): StreamedResponse
    {
        $company = $this->resolveCompany($request);
        Gate::authorize('view', $company);
        abort_if(! $fileStorage->privateExists($company->nib_path), 404, 'Dokumen NIB tidak ditemukan.');

        $extension = pathinfo($company->nib_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'NIB-'.Str::slug($company->name).'.'.$extension;

        return $fileStorage->downloadPrivate($company->nib_path, $filename);
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }

    private function generateUniqueSlug(string $name, int $ignoreId): string
    {
        $baseSlug = Str::slug($name) ?: 'perusahaan';
        $slug = $baseSlug;
        $counter = 2;

        while (Company::query()->where('slug', $slug)->where('id', '!=', $ignoreId)->exists()) {
            $slug = $baseSlug.'-'.$counter;
            $counter++;
        }

        return $slug;
    }
}
