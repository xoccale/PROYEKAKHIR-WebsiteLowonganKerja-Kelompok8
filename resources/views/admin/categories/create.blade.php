@extends('layouts.admin')

@section('title', 'Tambah Kategori | Admin PloyeeHub')

@section('admin-content')
    <div>
        <a href="{{ route('admin.categories.index') }}" class="inline-flex items-center gap-1 text-xs font-semibold text-primary hover:underline">
            <span class="material-symbols-outlined text-[16px]">arrow_back</span>
            Kembali ke Daftar Kategori
        </a>
        <h1 class="mt-1 text-xl font-bold text-brand-ink">Tambah Kategori Lowongan</h1>
    </div>

    <div
        class="max-w-2xl rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100"
        x-data="{
            name: @js(old('name', '')),
            slug: @js(old('slug', '')),
            icon: @js(old('icon', 'work_outline')),
            slugTouched: false,
            toSlug(val) {
                return val.toLowerCase().trim()
                    .replace(/[^a-z0-9\s-]/g, '')
                    .replace(/\s+/g, '-')
                    .replace(/-+/g, '-');
            }
        }"
    >
        <form method="POST" action="{{ route('admin.categories.store') }}" class="space-y-5">
            @csrf

            <div>
                <label for="name" class="mb-1.5 block text-xs font-bold text-brand-ink">Nama Kategori <span class="text-rose-500">*</span></label>
                <input
                    id="name"
                    type="text"
                    name="name"
                    x-model="name"
                    x-on:input="if (!slugTouched) slug = toSlug(name)"
                    required
                    placeholder="Contoh: Teknologi Informasi"
                    class="h-11 w-full rounded-xl border border-slate-200 px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                >
                @error('name')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="slug" class="mb-1.5 block text-xs font-bold text-brand-ink">Slug URL <span class="text-rose-500">*</span></label>
                <input
                    id="slug"
                    type="text"
                    name="slug"
                    x-model="slug"
                    x-on:input="slugTouched = true"
                    required
                    placeholder="teknologi-informasi"
                    class="h-11 w-full rounded-xl border border-slate-200 font-mono px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                >
                @error('slug')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="icon" class="mb-1.5 block text-xs font-bold text-brand-ink">Ikon Material Symbol</label>
                <div class="flex items-center gap-3">
                    <input
                        id="icon"
                        type="text"
                        name="icon"
                        x-model="icon"
                        placeholder="code, design_services, campaign..."
                        class="h-11 flex-1 rounded-xl border border-slate-200 font-mono px-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                    >
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        <span class="material-symbols-outlined text-[22px]" x-text="icon || 'category'"></span>
                    </div>
                </div>
                <p class="mt-1 text-[11px] text-brand-slate">Gunakan nama ikon dari Material Symbols Outlined (contoh: <code class="font-mono">code</code>, <code class="font-mono">palette</code>, <code class="font-mono">local_shipping</code>).</p>
                @error('icon')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="description" class="mb-1.5 block text-xs font-bold text-brand-ink">Deskripsi Singkat</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Penjelasan singkat cakupan pekerjaan pada kategori ini..."
                    class="w-full rounded-xl border border-slate-200 p-3.5 text-sm text-brand-ink focus:border-primary focus:outline-none focus:ring-1 focus:ring-primary"
                >{{ old('description') }}</textarea>
                @error('description')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center justify-end gap-3 pt-2">
                <a href="{{ route('admin.categories.index') }}" class="inline-flex h-10 items-center rounded-xl border border-slate-200 px-4 text-sm font-semibold text-brand-slate hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-primary px-5 text-sm font-bold text-white hover:bg-primary/90">
                    <span class="material-symbols-outlined text-[18px]">save</span>
                    Simpan Kategori
                </button>
            </div>
        </form>
    </div>
@endsection
