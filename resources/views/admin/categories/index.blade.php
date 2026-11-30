@extends('layouts.admin')

@section('title', 'Kelola Kategori | Admin PloyeeHub')

@section('admin-content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-xl font-bold text-brand-ink">Kategori Lowongan</h1>
            <p class="text-sm text-brand-slate">Kelola master kategori pekerjaan yang tampil di pencarian dan formulir lowongan.</p>
        </div>
        <a
            href="{{ route('admin.categories.create') }}"
            class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-brand-orange px-4 text-sm font-bold text-brand-ink shadow-sm hover:bg-orange-500"
        >
            <span class="material-symbols-outlined text-[18px]">add</span>
            Tambah Kategori
        </a>
    </div>

    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-100">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Kategori</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Slug</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Ikon</th>
                        <th class="px-5 py-3.5 text-left text-xs font-bold uppercase tracking-wide text-brand-slate">Lowongan</th>
                        <th class="px-5 py-3.5 text-right text-xs font-bold uppercase tracking-wide text-brand-slate">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-50">
                    @forelse ($categories as $category)
                        <tr class="hover:bg-slate-50/50">
                            <td class="px-5 py-4">
                                <p class="text-sm font-semibold text-brand-ink">{{ $category->name }}</p>
                                @if ($category->description)
                                    <p class="mt-0.5 line-clamp-1 text-xs text-brand-slate">{{ $category->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-brand-slate">{{ $category->slug }}</td>
                            <td class="px-5 py-4">
                                @if ($category->icon)
                                    <span class="inline-flex items-center gap-1.5 rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                                        <span class="material-symbols-outlined text-[16px]">{{ $category->icon }}</span>
                                        <span class="font-mono">{{ $category->icon }}</span>
                                    </span>
                                @else
                                    <span class="text-xs text-brand-slate">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-bold text-brand-ink">
                                    {{ $category->job_listings_count }} lowongan
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="{{ route('admin.categories.edit', $category) }}" class="rounded-lg p-1.5 text-brand-slate hover:bg-slate-100 hover:text-primary" title="Edit">
                                        <span class="material-symbols-outlined text-[18px]">edit</span>
                                    </a>
                                    <form
                                        method="POST"
                                        action="{{ route('admin.categories.destroy', $category) }}"
                                        x-data
                                        x-on:submit.prevent="if(confirm('Hapus kategori {{ addslashes($category->name) }}?')) $el.submit()"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg p-1.5 text-brand-slate hover:bg-rose-50 hover:text-rose-600" title="Hapus">
                                            <span class="material-symbols-outlined text-[18px]">delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center text-sm text-brand-slate">Belum ada kategori lowongan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($categories->hasPages())
            <div class="border-t border-slate-100 px-5 py-4">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection
