@extends('layouts.admin')

@section('title', 'Pembayaran Paket Recruiter | Admin PloyeeHub')

@section('admin-content')
    <div
        x-data="{
            rejectOpen: false,
            rejectUrl: '',
            rejectCompanyName: '',
            openReject(url, name) {
                this.rejectUrl = url;
                this.rejectCompanyName = name;
                this.rejectOpen = true;
            }
        }"
        class="space-y-6"
    >
        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-primary/10 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-primary">
                Manajemen Paket &amp; Pembayaran
            </span>
            <h1 class="mt-2 text-2xl font-bold text-brand-ink">Verifikasi Pembayaran Paket Recruiter</h1>
            <p class="text-sm text-brand-slate">Tinjau bukti transfer perusahaan sebelum mengaktifkan paket langganan Bulanan atau Tahunan.</p>

            <div class="mt-5 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold {{ !request('status') ? 'bg-primary text-white shadow-sm' : 'bg-slate-100 text-brand-slate hover:bg-slate-200' }}">
                    <span>Semua</span>
                    <span class="rounded-full bg-white/20 px-2 py-0.5 text-[11px]">{{ $totalCount }}</span>
                </a>
                <a href="{{ route('admin.subscriptions.index', ['status' => 'pending']) }}" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold {{ request('status') === 'pending' ? 'bg-primary text-white shadow-sm' : 'bg-amber-50 text-amber-800 hover:bg-amber-100' }}">
                    <span>Menunggu Verifikasi</span>
                    <span class="rounded-full {{ request('status') === 'pending' ? 'bg-white/20' : 'bg-amber-200/70' }} px-2 py-0.5 text-[11px]">{{ $pendingCount }}</span>
                </a>
                <a href="{{ route('admin.subscriptions.index', ['status' => 'active']) }}" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold {{ request('status') === 'active' ? 'bg-primary text-white shadow-sm' : 'bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">
                    <span>Aktif</span>
                    <span class="rounded-full {{ request('status') === 'active' ? 'bg-white/20' : 'bg-emerald-200/70' }} px-2 py-0.5 text-[11px]">{{ $activeCount }}</span>
                </a>
                <a href="{{ route('admin.subscriptions.index', ['status' => 'rejected']) }}" class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold {{ request('status') === 'rejected' ? 'bg-primary text-white shadow-sm' : 'bg-rose-50 text-rose-800 hover:bg-rose-100' }}">
                    <span>Ditolak</span>
                    <span class="rounded-full {{ request('status') === 'rejected' ? 'bg-white/20' : 'bg-rose-200/70' }} px-2 py-0.5 text-[11px]">{{ $rejectedCount }}</span>
                </a>
            </div>
        </div>

        <form method="GET" action="{{ route('admin.subscriptions.index') }}" class="flex flex-wrap gap-3 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-slate-100">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="flex h-10 min-w-60 flex-1 items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 focus-within:border-primary focus-within:ring-1 focus-within:ring-primary">
                <span class="material-symbols-outlined shrink-0 text-[18px] text-brand-slate">search</span>
                <input
                    type="text"
                    name="q"
                    value="{{ request('q') }}"
                    placeholder="Cari nama perusahaan atau nama pengirim..."
                    class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0"
                >
            </div>
            <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-4 text-sm font-bold text-white hover:bg-primary/90">
                <span class="material-symbols-outlined text-[16px]">search</span>
                Cari
            </button>
            @if (request()->anyFilled(['q', 'status']))
                <a href="{{ route('admin.subscriptions.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                    Reset
                </a>
            @endif
        </form>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-100">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Perusahaan</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Paket &amp; Nominal</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Pengirim &amp; Bukti</th>
                            <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Status &amp; Masa Aktif</th>
                            <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        @forelse ($subscriptions as $sub)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-4 align-top">
                                    <p class="text-sm font-bold text-brand-ink">{{ $sub->company?->name ?? '—' }}</p>
                                    <p class="text-xs text-brand-slate">{{ $sub->company?->user?->email ?? '—' }}</p>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <p class="font-bold text-brand-ink">{{ $sub->plan?->name ?? '—' }}</p>
                                    <p class="font-semibold text-primary">{{ $sub->formattedAmount() }}</p>
                                    <p class="text-brand-slate">{{ $sub->plan?->duration_days }} hari</p>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <p class="font-semibold text-brand-ink">{{ $sub->sender_name ?: '—' }}</p>
                                    <p class="text-brand-slate">{{ $sub->created_at?->translatedFormat('d M Y, H:i') }}</p>
                                    @if ($sub->payment_note)
                                        <p class="mt-1 max-w-xs text-brand-slate">{{ $sub->payment_note }}</p>
                                    @endif
                                    <a href="{{ route('admin.subscriptions.proof', $sub) }}" target="_blank" rel="noopener noreferrer" class="mt-1.5 inline-flex items-center gap-1 rounded-lg bg-primary/10 px-2.5 py-1 text-[11px] font-bold text-primary hover:bg-primary hover:text-white">
                                        <span class="material-symbols-outlined text-[14px]">visibility</span>
                                        Lihat Bukti Bayar
                                    </a>
                                </td>
                                <td class="px-5 py-4 align-top text-xs">
                                    <x-status-badge :status="$sub->status" />
                                    @if ($sub->starts_at && $sub->ends_at)
                                        <p class="mt-1.5 text-brand-slate">Aktif s.d. <strong>{{ $sub->ends_at->translatedFormat('d M Y') }}</strong></p>
                                    @endif
                                    @if ($sub->admin_note)
                                        <p class="mt-1 max-w-xs text-rose-700">{{ $sub->admin_note }}</p>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top text-right">
                                    <div class="flex flex-wrap items-center justify-end gap-1.5">
                                        @if ($sub->isPending())
                                            <form method="POST" action="{{ route('admin.subscriptions.approve', $sub) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-emerald-700">
                                                    <span class="material-symbols-outlined text-[16px]">check_circle</span>
                                                    Setujui
                                                </button>
                                            </form>
                                            <button
                                                type="button"
                                                @click="openReject('{{ route('admin.subscriptions.reject', $sub) }}', '{{ addslashes($sub->company?->name ?? 'Perusahaan') }}')"
                                                class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-3 py-1.5 text-xs font-bold text-rose-700 hover:bg-rose-600 hover:text-white"
                                            >
                                                <span class="material-symbols-outlined text-[16px]">cancel</span>
                                                Tolak
                                            </button>
                                        @else
                                            <span class="text-xs text-brand-slate">Selesai ditinjau</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-12 text-center text-sm text-brand-slate">Belum ada pengajuan pembayaran paket.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($subscriptions->hasPages())
                <div class="border-t border-slate-100 px-5 py-4">
                    {{ $subscriptions->links() }}
                </div>
            @endif
        </div>

        {{-- Modal Tolak Pembayaran --}}
        <div
            x-show="rejectOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-brand-ink/60 p-4 backdrop-blur-sm"
            @keydown.escape.window="rejectOpen = false"
        >
            <div @click.outside="rejectOpen = false" class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-base font-bold text-brand-ink">Tolak Pembayaran Paket</h2>
                <p class="mt-1 text-xs text-brand-slate">
                    Berikan alasan penolakan yang jelas untuk <span class="font-bold text-brand-ink" x-text="rejectCompanyName"></span>.
                </p>
                <form method="POST" :action="rejectUrl" class="mt-4 space-y-4">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label for="admin_note" class="mb-1.5 block text-xs font-bold text-brand-ink">Alasan Penolakan <span class="text-rose-600">*</span></label>
                        <textarea
                            id="admin_note"
                            name="admin_note"
                            rows="3"
                            required
                            maxlength="1000"
                            placeholder="cth. Bukti transfer buram atau nominal transfer tidak sesuai paket yang dipilih."
                            class="w-full rounded-xl border border-slate-200 p-3 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                        ></textarea>
                    </div>
                    <div class="flex justify-end gap-2">
                        <button type="button" @click="rejectOpen = false" class="rounded-xl border border-slate-200 px-4 py-2 text-xs font-bold text-brand-slate hover:bg-slate-50">
                            Batal
                        </button>
                        <button type="submit" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">
                            Tolak Pembayaran
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection
