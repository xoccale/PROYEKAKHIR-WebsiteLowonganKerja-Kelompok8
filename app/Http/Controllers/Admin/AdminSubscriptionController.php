<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectSubscriptionRequest;
use App\Models\ActivityLog;
use App\Models\CompanySubscription;
use App\Services\FileStorageService;
use App\Services\RecruiterQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminSubscriptionController extends Controller
{
    public function index(Request $request): View
    {
        $query = CompanySubscription::query()
            ->with(['company.user', 'plan', 'verifiedBy'])
            ->latest('created_at');

        if ($status = $request->input('status')) {
            $statusEnum = SubscriptionStatus::tryFrom($status);
            if ($statusEnum) {
                $query->where('status', $statusEnum->value);
            }
        }

        if ($search = $request->input('q')) {
            $pattern = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($pattern): void {
                $q->whereRaw('LOWER(COALESCE(sender_name, \'\')) LIKE ?', [$pattern])
                    ->orWhereHas('company', fn ($cq) => $cq->whereRaw('LOWER(name) LIKE ?', [$pattern]));
            });
        }

        $subscriptions = $query->paginate(15)->withQueryString();

        $totalCount = CompanySubscription::count();
        $pendingCount = CompanySubscription::where('status', SubscriptionStatus::Pending->value)->count();
        $activeCount = CompanySubscription::where('status', SubscriptionStatus::Active->value)->count();
        $rejectedCount = CompanySubscription::where('status', SubscriptionStatus::Rejected->value)->count();

        return view('admin.subscriptions.index', compact(
            'subscriptions',
            'totalCount',
            'pendingCount',
            'activeCount',
            'rejectedCount',
        ));
    }

    public function approve(
        Request $request,
        CompanySubscription $subscription,
        RecruiterQuotaService $quotaService,
    ): RedirectResponse {
        $subscription->load(['company', 'plan']);

        DB::transaction(function () use ($request, $subscription, $quotaService): void {
            $currentActive = $quotaService->activeSubscription($subscription->company);
            $now = now();
            $startsAt = $currentActive !== null && $currentActive->id !== $subscription->id
                ? $currentActive->ends_at
                : $now;
            $endsAt = $startsAt->copy()->addDays($subscription->plan->duration_days);

            if ($currentActive !== null && $currentActive->id !== $subscription->id) {
                $currentActive->status = SubscriptionStatus::Expired;
                $currentActive->save();
            }

            $subscription->status = SubscriptionStatus::Active;
            $subscription->admin_note = null;
            $subscription->verified_by = $request->user()->id;
            $subscription->verified_at = $now;
            $subscription->starts_at = $now;
            $subscription->ends_at = $endsAt;
            $subscription->save();

            ActivityLog::record(
                'approve_subscription',
                "Menyetujui {$subscription->plan->name} untuk {$subscription->company->name}",
                $subscription,
            );
        });

        return back()->with(
            'status',
            "Paket {$subscription->plan->name} untuk {$subscription->company->name} berhasil diaktifkan hingga {$subscription->fresh()->ends_at->translatedFormat('d M Y')}."
        );
    }

    public function reject(RejectSubscriptionRequest $request, CompanySubscription $subscription): RedirectResponse
    {
        $subscription->load(['company', 'plan']);
        $note = $request->validated()['admin_note'];

        $subscription->status = SubscriptionStatus::Rejected;
        $subscription->admin_note = $note;
        $subscription->verified_by = $request->user()->id;
        $subscription->verified_at = now();
        $subscription->save();

        ActivityLog::record(
            'reject_subscription',
            "Menolak pembayaran {$subscription->plan->name} untuk {$subscription->company->name}: {$note}",
            $subscription,
        );

        return back()->with('status', "Pembayaran {$subscription->company->name} telah ditolak.");
    }

    public function downloadProof(CompanySubscription $subscription, FileStorageService $fileStorage): StreamedResponse
    {
        $subscription->load('company');
        abort_if(
            ! $fileStorage->privateExists($subscription->payment_proof_path),
            404,
            'Bukti pembayaran tidak ditemukan di penyimpanan.'
        );

        $extension = pathinfo($subscription->payment_proof_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'Bukti-Bayar-'.Str::slug($subscription->company->name).'-'.$subscription->id.'.'.$extension;

        return $fileStorage->previewPrivate($subscription->payment_proof_path, $filename);
    }
}
