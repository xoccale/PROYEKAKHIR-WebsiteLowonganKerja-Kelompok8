@extends('layouts.recruiter')

@section('title', 'Paket & Tagihan | PloyeeHub')

@section('recruiter-content')
    @include('recruiter.partials.verification-banner', ['company' => $company])
    @include('recruiter.partials.quota-banner', ['quotaSummary' => $quotaSummary])

    <section class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
        <div>
            <p class="mb-1 text-xs font-bold uppercase tracking-wider text-primary">Langganan Perusahaan</p>
            <h1 class="text-2xl font-extrabold text-brand-ink sm:text-3xl">Paket &amp; Pembayaran</h1>
            <p class="mt-1 text-sm text-brand-slate">
                Pilih paket langganan untuk publikasi lowongan tanpa batas setelah kuota gratis habis, lalu unggah bukti transfer untuk diverifikasi admin.
            </p>
        </div>
    </section>

    {{-- Plan Cards & Payment Form --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-12" x-data="{ selectedPlanId: @js((string) old('subscription_plan_id', $plans->first()?->id ?? '')) }">
        <div class="space-y-6 lg:col-span-7">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @foreach ($plans as $plan)
                    @php
                        $isAnnual = $plan->slug === 'tahunan';
                    @endphp
                    <button
                        type="button"
                        @click="selectedPlanId = '{{ $plan->id }}'"
                        :class="selectedPlanId === '{{ $plan->id }}' ? 'border-brand-blue bg-blue-50/40 ring-2 ring-brand-blue/25' : 'border-slate-200 bg-white hover:border-brand-blue/60'"
                        class="relative flex flex-col justify-between rounded-2xl border p-5 text-left shadow-card transition"
                    >
                        @if ($isAnnual)
                            <span class="absolute right-4 top-4 rounded-full bg-brand-orange/20 px-2.5 py-0.5 text-[11px] font-extrabold text-brand-ink">
                                Hemat 33%
                            </span>
                        @endif
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-primary-fixed text-primary">
                                    <span class="material-symbols-outlined text-[20px]">{{ $isAnnual ? 'workspace_premium' : 'calendar_month' }}</span>
                                </span>
                                <h2 class="text-base font-extrabold text-brand-ink">{{ $plan->name }}</h2>
                            </div>
                            <p class="mt-4 text-3xl font-extrabold text-brand-ink">
                                {{ $plan->formattedPrice() }}
                                <span class="text-xs font-semibold text-brand-slate">/ {{ $plan->duration_days }} hari</span>
                            </p>
                            <p class="mt-2 text-xs leading-relaxed text-brand-slate">{{ $plan->description }}</p>
                        </div>
                        <div class="mt-4 flex items-center gap-1.5 text-xs font-bold" :class="selectedPlanId === '{{ $plan->id }}' ? 'text-primary' : 'text-brand-slate'">
                            <span class="material-symbols-outlined text-[16px]" x-text="selectedPlanId === '{{ $plan->id }}' ? 'radio_button_checked' : 'radio_button_unchecked'"></span>
                            <span x-text="selectedPlanId === '{{ $plan->id }}' ? 'Paket Dipilih' : 'Pilih Paket Ini'"></span>
                        </div>
                    </button>
                @endforeach
            </div>

            {{-- Bank Transfer Details --}}
            <section class="rounded-2xl bg-white p-6 shadow-card">
                <h2 class="text-base font-bold text-brand-ink">Instruksi Pembayaran (Transfer Bank)</h2>
                <p class="mt-1 text-xs text-brand-slate">
                    Transfer sesuai nominal paket yang dipilih ke salah satu rekening resmi PloyeeHub di bawah ini, lalu unggah bukti transfer pada formulir di samping.
                </p>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @foreach ($bankAccounts as $account)
                        <div class="rounded-xl border border-slate-200 bg-surface-container-low p-4">
                            <p class="text-xs font-bold uppercase tracking-wider text-primary">{{ $account['bank'] }}</p>
                            <p class="mt-1 font-mono text-base font-extrabold text-brand-ink">{{ $account['number'] }}</p>
                            <p class="mt-0.5 text-xs text-brand-slate">a.n. {{ $account['holder'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Upload Payment Proof Form --}}
        <aside class="lg:col-span-5">
            <form
                method="POST"
                action="{{ route('recruiter.billing.store') }}"
                enctype="multipart/form-data"
                class="space-y-4 rounded-2xl bg-white p-6 shadow-card"
            >
                @csrf
                <div>
                    <h2 class="text-base font-bold text-brand-ink">Konfirmasi Pembayaran</h2>
                    <p class="mt-1 text-xs text-brand-slate">Admin akan memverifikasi bukti bayar Anda sebelum paket diaktifkan.</p>
                </div>

                <div>
                    <label for="subscription_plan_id" class="mb-1.5 block text-xs font-bold text-brand-ink">
                        Paket Langganan <span class="text-brand-orange">*</span>
                    </label>
                    <select
                        id="subscription_plan_id"
                        name="subscription_plan_id"
                        x-model="selectedPlanId"
                        required
                        class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm font-semibold text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                    >
                        <option value="">Pilih paket langganan</option>
                        @foreach ($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} — {{ $plan->formattedPrice() }} ({{ $plan->duration_days }} hari)</option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('subscription_plan_id')" class="mt-1" />
                </div>

                <div>
                    <label for="sender_name" class="mb-1.5 block text-xs font-bold text-brand-ink">
                        Nama Pengirim / Pemilik Rekening <span class="text-brand-orange">*</span>
                    </label>
                    <input
                        id="sender_name"
                        name="sender_name"
                        type="text"
                        value="{{ old('sender_name', $company->name) }}"
                        required
                        maxlength="120"
                        placeholder="cth. PT Nusantara Digital / Budi Santoso"
                        class="h-11 w-full rounded-xl border-slate-300 bg-surface-container-low px-3.5 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                    >
                    <x-input-error :messages="$errors->get('sender_name')" class="mt-1" />
                </div>

                <div>
                    <label for="payment_proof" class="mb-1.5 block text-xs font-bold text-brand-ink">
                        Bukti Transfer (PDF/JPG/PNG, maks 2 MB) <span class="text-brand-orange">*</span>
                    </label>
                    <input
                        id="payment_proof"
                        name="payment_proof"
                        type="file"
                        accept="application/pdf,image/jpeg,image/png"
                        required
                        class="block w-full text-sm text-brand-slate file:mr-4 file:rounded-xl file:border-0 file:bg-primary-fixed file:px-4 file:py-2 file:text-xs file:font-bold file:text-primary hover:file:bg-blue-100"
                    >
                    <x-input-error :messages="$errors->get('payment_proof')" class="mt-1" />
                </div>

                <div>
                    <label for="payment_note" class="mb-1.5 block text-xs font-bold text-brand-ink">Catatan Pembayaran (Opsional)</label>
                    <textarea
                        id="payment_note"
                        name="payment_note"
                        rows="2"
                        maxlength="500"
                        placeholder="cth. Transfer via BCA tanggal 4 Des 2026 pukul 10:15"
                        class="w-full rounded-xl border-slate-300 bg-surface-container-low p-3 text-sm text-brand-ink focus:border-brand-blue focus:bg-white focus:ring-brand-support"
                    >{{ old('payment_note') }}</textarea>
                    <x-input-error :messages="$errors->get('payment_note')" class="mt-1" />
                </div>

                <button
                    type="submit"
                    @disabled($quotaSummary['pending_subscription'] !== null)
                    class="flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand-orange text-sm font-extrabold text-brand-ink shadow-sm transition hover:bg-orange-500 disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <span class="material-symbols-outlined text-[18px]">upload_file</span>
                    {{ $quotaSummary['pending_subscription'] !== null ? 'Menunggu Verifikasi Admin' : 'Kirim Bukti Pembayaran' }}
                </button>
            </form>
        </aside>
    </div>

    {{-- Subscription History --}}
    <section class="rounded-2xl bg-white p-6 shadow-card">
        <h2 class="text-base font-bold text-brand-ink">Riwayat Pembayaran &amp; Paket</h2>
        @if ($subscriptions->isEmpty())
            <p class="mt-3 text-sm text-brand-slate">Belum ada riwayat pengajuan pembayaran paket.</p>
        @else
            <div class="mt-4 overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead>
                        <tr class="bg-surface-container-low text-xs font-bold text-brand-slate">
                            <th class="rounded-l-xl px-4 py-3">Paket</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Pengirim</th>
                            <th class="px-4 py-3">Masa Aktif</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="rounded-r-xl px-4 py-3 text-right">Bukti</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($subscriptions as $sub)
                            <tr>
                                <td class="px-4 py-3.5 font-bold text-brand-ink">{{ $sub->plan?->name ?? 'Paket' }}</td>
                                <td class="px-4 py-3.5 font-semibold text-brand-ink">{{ $sub->formattedAmount() }}</td>
                                <td class="px-4 py-3.5 text-xs text-brand-slate">
                                    <p class="font-semibold text-brand-ink">{{ $sub->sender_name ?: '—' }}</p>
                                    <p>{{ $sub->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-brand-slate">
                                    @if ($sub->starts_at && $sub->ends_at)
                                        {{ $sub->starts_at->translatedFormat('d M Y') }} – {{ $sub->ends_at->translatedFormat('d M Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <x-status-badge :status="$sub->status" />
                                    @if ($sub->admin_note)
                                        <p class="mt-1 text-xs text-rose-700">{{ $sub->admin_note }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <a href="{{ route('recruiter.billing.proof', $sub) }}" class="inline-flex items-center gap-1 rounded-lg bg-primary/10 px-3 py-1.5 text-xs font-bold text-primary hover:bg-primary hover:text-white">
                                        <span class="material-symbols-outlined text-[15px]">download</span>
                                        Unduh
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
