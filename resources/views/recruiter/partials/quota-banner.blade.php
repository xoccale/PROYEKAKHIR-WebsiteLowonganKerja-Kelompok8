@php
    $activeSub = $quotaSummary['active_subscription'] ?? null;
    $pendingSub = $quotaSummary['pending_subscription'] ?? null;
    $isPromo = (bool) ($quotaSummary['is_promo'] ?? false);
    $promoEndsAt = $quotaSummary['promo_ends_at'] ?? null;
    $freeLimit = (int) ($quotaSummary['free_limit'] ?? 5);
    $usedFree = (int) ($quotaSummary['used_free_jobs'] ?? 0);
    $remainingFree = (int) ($quotaSummary['remaining_free_jobs'] ?? $freeLimit);
@endphp

@if ($activeSub)
    <section class="flex flex-col justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 shadow-sm sm:flex-row sm:items-center">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-600 text-white">
                <span class="material-symbols-outlined text-[20px]">workspace_premium</span>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-emerald-950">{{ $activeSub->plan?->name ?? 'Paket Aktif' }}</h2>
                    <span class="rounded-full bg-emerald-200/80 px-2.5 py-0.5 text-[11px] font-bold text-emerald-900">Tak Terbatas</span>
                </div>
                <p class="mt-0.5 text-xs text-emerald-900">
                    Publikasi lowongan tanpa batas kuota aktif hingga <strong>{{ $activeSub->ends_at?->translatedFormat('d M Y') }}</strong>.
                </p>
            </div>
        </div>
        <a href="{{ route('recruiter.billing.index') }}" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl border border-emerald-300 bg-white px-4 text-xs font-bold text-emerald-900 hover:bg-emerald-100">
            <span class="material-symbols-outlined text-[17px]">receipt_long</span>
            Kelola Paket
        </a>
    </section>
@elseif ($isPromo)
    <section class="flex flex-col justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50/80 p-4 shadow-sm sm:flex-row sm:items-center">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary text-white">
                <span class="material-symbols-outlined text-[20px]">celebration</span>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold text-brand-ink">Masa Promo Launching PloyeeHub</h2>
                    <span class="rounded-full bg-primary-fixed px-2.5 py-0.5 text-[11px] font-bold text-primary">
                        Gratis s.d. {{ $promoEndsAt?->translatedFormat('d M Y') }}
                    </span>
                </div>
                <p class="mt-0.5 text-xs text-brand-slate">
                    Selama masa promo 3 bulan peluncuran, perusahaan terverifikasi dapat mempublikasikan lowongan tanpa batas. Setelah promo berakhir, berlaku kuota <strong>gratis {{ $freeLimit }} lowongan pertama</strong> lalu Paket Bulanan / Tahunan.
                </p>
                @if ($pendingSub)
                    <p class="mt-1 text-xs font-bold text-amber-800">
                        Pengajuan {{ $pendingSub->plan?->name }} sedang menunggu verifikasi admin.
                    </p>
                @endif
            </div>
        </div>
        <a href="{{ route('recruiter.billing.index') }}" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl bg-white px-4 text-xs font-bold text-primary shadow-sm ring-1 ring-blue-200 hover:bg-blue-100">
            <span class="material-symbols-outlined text-[17px]">payments</span>
            Lihat Paket
        </a>
    </section>
@else
    <section class="flex flex-col justify-between gap-3 rounded-xl border {{ $remainingFree > 0 ? 'border-slate-200 bg-white' : 'border-rose-200 bg-rose-50' }} p-4 shadow-sm sm:flex-row sm:items-center">
        <div class="flex items-start gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $remainingFree > 0 ? 'bg-primary-fixed text-primary' : 'bg-rose-600 text-white' }}">
                <span class="material-symbols-outlined text-[20px]">{{ $remainingFree > 0 ? 'confirmation_number' : 'lock' }}</span>
            </span>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h2 class="text-sm font-bold {{ $remainingFree > 0 ? 'text-brand-ink' : 'text-rose-950' }}">
                        @if ($remainingFree > 0)
                            Sisa Kuota Gratis: {{ $remainingFree }} / {{ $freeLimit }} lowongan
                        @else
                            Kuota Gratis {{ $freeLimit }} Lowongan Telah Habis
                        @endif
                    </h2>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $remainingFree > 0 ? 'bg-slate-100 text-brand-slate' : 'bg-rose-200 text-rose-900' }}">
                        Terpakai {{ min($usedFree, $freeLimit) }}/{{ $freeLimit }}
                    </span>
                </div>
                <p class="mt-0.5 text-xs {{ $remainingFree > 0 ? 'text-brand-slate' : 'text-rose-900' }}">
                    @if ($remainingFree > 0)
                        Anda masih memiliki {{ $remainingFree }} slot publikasi lowongan gratis. Jika habis, upgrade ke Paket Bulanan (Rp 150.000) atau Tahunan (Rp 1.200.000).
                    @else
                        Simpan lowongan sebagai <strong>Draft</strong> atau upgrade ke Paket Bulanan / Tahunan untuk mempublikasikan lowongan baru.
                    @endif
                </p>
                @if ($pendingSub)
                    <p class="mt-1 text-xs font-bold text-amber-800">
                        Pengajuan {{ $pendingSub->plan?->name }} sedang menunggu verifikasi admin.
                    </p>
                @endif
            </div>
        </div>
        <a href="{{ route('recruiter.billing.index') }}" class="inline-flex h-10 shrink-0 items-center gap-1.5 rounded-xl {{ $remainingFree > 0 ? 'border border-brand-blue bg-white text-brand-blue hover:bg-blue-50' : 'bg-brand-orange text-brand-ink shadow-sm hover:bg-orange-500' }} px-4 text-xs font-bold">
            <span class="material-symbols-outlined text-[17px]">upgrade</span>
            {{ $remainingFree > 0 ? 'Lihat Paket' : 'Upgrade Paket' }}
        </a>
    </section>
@endif
