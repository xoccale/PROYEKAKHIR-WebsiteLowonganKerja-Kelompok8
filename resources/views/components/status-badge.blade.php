@props([
    'status',
])

@php
    $statusValue = $status instanceof \BackedEnum ? $status->value : (string) $status;
    $statuses = [
        'pending' => ['Menunggu', 'border-blue-200 bg-blue-50 text-blue-700'],
        'reviewed' => ['Ditinjau', 'border-orange-200 bg-orange-50 text-orange-800'],
        'interview' => ['Wawancara', 'border-orange-200 bg-orange-50 text-orange-800'],
        'accepted' => ['Diterima', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        'rejected' => ['Ditolak', 'border-rose-200 bg-rose-50 text-rose-700'],
        'verified' => ['Terverifikasi', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        'active' => ['Aktif', 'border-emerald-200 bg-emerald-50 text-emerald-700'],
        'draft' => ['Draft', 'border-slate-200 bg-slate-50 text-brand-slate'],
        'closed' => ['Ditutup', 'border-slate-200 bg-slate-50 text-brand-slate'],
        'expired' => ['Berakhir', 'border-slate-200 bg-slate-50 text-brand-slate'],
    ];
    [$label, $classes] = $statuses[$statusValue] ?? [str($statusValue)->headline(), 'border-slate-200 bg-slate-50 text-brand-slate'];
@endphp

<span {{ $attributes->class(['inline-flex items-center rounded-full border px-3 py-1 text-xs font-bold', $classes]) }}>
    {{ $label }}
</span>
