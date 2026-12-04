<?php

namespace App\Http\Controllers\Recruiter;

use App\Enums\SubscriptionStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recruiter\StoreSubscriptionRequest;
use App\Models\ActivityLog;
use App\Models\Company;
use App\Models\CompanySubscription;
use App\Models\SubscriptionPlan;
use App\Services\FileStorageService;
use App\Services\RecruiterQuotaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class RecruiterBillingController extends Controller
{
    public function index(Request $request, RecruiterQuotaService $quotaService): View
    {
        $company = $this->resolveCompany($request);
        $plans = SubscriptionPlan::query()
            ->where('is_active', true)
            ->orderBy('duration_days')
            ->get();

        $subscriptions = $company->subscriptions()
            ->with('plan')
            ->latest('created_at')
            ->get();

        return view('recruiter.billing.index', [
            'company' => $company,
            'plans' => $plans,
            'subscriptions' => $subscriptions,
            'quotaSummary' => $quotaService->summary($company),
            'bankAccounts' => config('billing.bank_accounts', []),
        ]);
    }

    public function store(
        StoreSubscriptionRequest $request,
        FileStorageService $fileStorage,
        RecruiterQuotaService $quotaService,
    ): RedirectResponse {
        $company = $this->resolveCompany($request);

        if ($quotaService->pendingSubscription($company) !== null) {
            return back()->with('error', 'Anda masih memiliki pengajuan pembayaran yang sedang menunggu verifikasi admin.');
        }

        $validated = $request->validated();
        $plan = SubscriptionPlan::query()->findOrFail((int) $validated['subscription_plan_id']);
        $proofPath = null;

        try {
            $proofPath = $fileStorage->storePrivate(
                $request->file('payment_proof'),
                'private/subscriptions/proofs',
                FileStorageService::IMAGE_DOCUMENT_MIME_TYPES,
            );

            $subscription = new CompanySubscription;
            $subscription->fill([
                'sender_name' => trim((string) $validated['sender_name']),
                'payment_note' => $validated['payment_note'] ?? null,
            ]);
            $subscription->company_id = $company->id;
            $subscription->subscription_plan_id = $plan->id;
            $subscription->amount = $plan->price;
            $subscription->payment_proof_path = $proofPath;
            $subscription->status = SubscriptionStatus::Pending;
            $subscription->save();
        } catch (Throwable $exception) {
            $fileStorage->deletePrivate($proofPath);
            throw $exception;
        }

        $log = new ActivityLog;
        $log->fill([
            'action' => 'subscription.submitted',
            'description' => 'Mengajukan pembayaran '.$plan->name.' untuk perusahaan '.$company->name,
            'subject_type' => CompanySubscription::class,
            'subject_id' => $subscription->id,
        ]);
        $log->user_id = $request->user()->id;
        $log->save();

        return redirect()
            ->route('recruiter.billing.index')
            ->with('status', 'Bukti pembayaran untuk '.$plan->name.' berhasil dikirim dan sedang menunggu verifikasi admin.');
    }

    public function downloadProof(
        Request $request,
        CompanySubscription $subscription,
        FileStorageService $fileStorage,
    ): StreamedResponse {
        $company = $this->resolveCompany($request);
        abort_unless($subscription->company_id === $company->id, 403);
        abort_if(
            ! $fileStorage->privateExists($subscription->payment_proof_path),
            404,
            'Bukti pembayaran tidak ditemukan di penyimpanan.'
        );

        $extension = pathinfo($subscription->payment_proof_path, PATHINFO_EXTENSION) ?: 'pdf';
        $filename = 'Bukti-Bayar-'.Str::slug($company->name).'-'.$subscription->id.'.'.$extension;

        return $fileStorage->downloadPrivate($subscription->payment_proof_path, $filename);
    }

    private function resolveCompany(Request $request): Company
    {
        $company = $request->user()?->company()->first();
        abort_if($company === null, 403, 'Profil perusahaan tidak ditemukan.');

        return $company;
    }
}
