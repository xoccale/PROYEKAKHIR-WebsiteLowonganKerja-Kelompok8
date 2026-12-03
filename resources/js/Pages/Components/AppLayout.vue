<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
    active: {
        type: String,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
const initials = computed(() => user.value.name
    .trim()
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part[0] ?? '')
    .join('')
    .toUpperCase() || '?');
const navigation = [
    { key: 'dashboard', label: 'Ringkasan', href: '/app', icon: 'space_dashboard' },
    { key: 'applications', label: 'Lamaran Saya', href: '/app/lamaran', icon: 'description' },
    { key: 'saved', label: 'Lowongan Tersimpan', href: '/app/tersimpan', icon: 'bookmark' },
    { key: 'profile', label: 'Profil Saya', href: '/app/profil', icon: 'person' },
];

</script>

<template>
    <div class="min-h-screen bg-brand-cream pb-20 font-sans text-brand-ink lg:pb-0">
        <aside class="fixed bottom-0 left-0 top-0 z-20 hidden w-64 flex-col justify-between overflow-y-auto bg-primary-container py-6 text-white lg:flex">
            <div class="px-5">
                <div class="mb-7 flex items-center gap-2.5">
                    <img :src="'/images/logo.jpg'" alt="PloyeeHub" class="h-9 w-auto rounded-lg bg-white p-1 object-contain">
                    <span class="text-xl font-bold tracking-tight">PloyeeHub</span>
                </div>

                <nav class="space-y-1" aria-label="Navigasi ruang kerja">
                    <p class="mb-3 px-3 text-xs font-bold uppercase tracking-wider text-blue-200">Ruang Kerja</p>
                    <Link v-for="item in navigation" :key="item.key" :href="item.href"
                          :aria-current="active === item.key ? 'page' : undefined"
                          :class="active === item.key
                              ? 'bg-primary font-bold text-white shadow-sm'
                              : 'font-semibold text-blue-100 hover:bg-primary hover:text-white'"
                          class="flex min-h-11 items-center gap-3 rounded-xl px-3 py-2.5 text-sm transition">
                        <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ item.icon }}</span>
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>
            </div>

            <div class="mt-6 px-4">
                <div class="flex items-center gap-3 rounded-xl bg-primary p-3.5">
                    <img v-if="user.photo_url" :src="user.photo_url" :alt="`Foto profil ${user.name}`"
                         class="h-10 w-10 shrink-0 rounded-lg object-cover">
                    <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-white/20 font-bold text-white">
                        {{ initials }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-bold text-white">{{ user.name }}</p>
                        <p class="truncate text-[11px] text-blue-100">{{ user.headline || 'Pencari Kerja' }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <div class="flex min-h-screen flex-col lg:pl-64">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-4 border-b border-slate-200/70 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <div class="flex shrink-0 items-center gap-2 font-extrabold text-brand-ink lg:hidden">
                        <img :src="'/images/logo.jpg'" alt="PloyeeHub" class="h-8 w-auto rounded-lg bg-white p-0.5 object-contain">
                        <span class="hidden sm:inline">PloyeeHub</span>
                    </div>
                    <form action="/lowongan" method="get" class="hidden max-w-sm flex-1 sm:block">
                        <div class="flex h-10 items-center gap-2 rounded-xl bg-slate-100 px-3 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-support">
                            <span class="material-symbols-outlined shrink-0 text-[20px] text-brand-slate" aria-hidden="true">search</span>
                            <label class="sr-only" for="workspace-search">Cari pekerjaan</label>
                            <input id="workspace-search" name="q" type="search" placeholder="Cari pekerjaan..."
                                   class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0">
                        </div>
                    </form>
                </div>

                <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                    <div class="flex min-w-0 items-center gap-2 rounded-full bg-slate-100 p-1.5 sm:pr-3">
                        <img v-if="user.photo_url" :src="user.photo_url" :alt="`Foto profil ${user.name}`"
                             class="h-9 w-9 shrink-0 rounded-full object-cover">
                        <span v-else class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-blue text-xs font-bold text-white">
                            {{ initials }}
                        </span>
                        <div class="hidden min-w-0 sm:block">
                            <p class="max-w-32 truncate text-xs font-bold text-brand-ink">{{ user.name }}</p>
                            <p class="max-w-32 truncate text-[10px] text-brand-slate">{{ user.headline || 'Pencari Kerja' }}</p>
                        </div>
                    </div>
                    <form method="POST" action="/logout">
                        <input type="hidden" name="_token" :value="csrfToken">
                        <button type="submit" aria-label="Keluar dari akun"
                            class="inline-flex h-10 items-center gap-1 rounded-xl px-3 text-sm font-semibold text-brand-blue hover:bg-blue-50">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">logout</span>
                            <span class="hidden sm:inline">Keluar</span>
                        </button>
                    </form>
                </div>
            </header>

            <div class="border-b border-slate-200/70 bg-white px-4 py-2.5 sm:hidden">
                <form action="/lowongan" method="get">
                    <div class="flex h-10 items-center gap-2 rounded-xl bg-slate-100 px-3 focus-within:bg-white focus-within:ring-2 focus-within:ring-brand-support">
                        <span class="material-symbols-outlined shrink-0 text-[20px] text-brand-slate" aria-hidden="true">search</span>
                        <label class="sr-only" for="workspace-search-mobile">Cari pekerjaan</label>
                        <input id="workspace-search-mobile" name="q" type="search" placeholder="Cari pekerjaan..."
                               class="h-full w-full border-0 bg-transparent p-0 text-sm text-brand-ink placeholder:text-brand-slate focus:outline-none focus:ring-0">
                    </div>
                </form>
            </div>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-7xl space-y-6">
                    <p v-if="flash.success" role="status"
                       class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-semibold text-emerald-800">
                        {{ flash.success }}
                    </p>
                    <p v-if="flash.error" role="alert"
                       class="rounded-xl border border-red-200 bg-red-50 p-4 font-semibold text-red-800">
                        {{ flash.error }}
                    </p>
                    <slot />
                </div>
            </main>
        </div>

        <nav class="fixed bottom-0 left-0 right-0 z-30 grid grid-cols-4 border-t border-slate-200 bg-white/95 py-1.5 backdrop-blur lg:hidden" aria-label="Navigasi cepat mobile">
            <Link v-for="item in navigation" :key="item.key" :href="item.href"
                  :aria-current="active === item.key ? 'page' : undefined"
                  :class="active === item.key ? 'text-brand-blue' : 'text-brand-slate'"
                  class="flex min-h-12 flex-col items-center justify-center gap-0.5 px-1 py-1 text-[10px] font-bold">
                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ item.icon }}</span>
                <span>{{ item.key === 'dashboard' ? 'Ringkasan' : item.key === 'applications' ? 'Lamaran' : item.key === 'saved' ? 'Tersimpan' : 'Profil' }}</span>
            </Link>
        </nav>
    </div>
</template>
