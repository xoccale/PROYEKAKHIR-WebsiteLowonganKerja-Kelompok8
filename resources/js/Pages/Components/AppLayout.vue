<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';

defineProps({
    active: {
        type: String,
        required: true,
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user);
const flash = computed(() => page.props.flash);

const navigation = [
    { key: 'dashboard', label: 'Ringkasan', href: '/app', icon: 'space_dashboard' },
    { key: 'applications', label: 'Lamaran Saya', href: '/app/lamaran', icon: 'description' },
    { key: 'saved', label: 'Lowongan Tersimpan', href: '/app/tersimpan', icon: 'bookmark' },
    { key: 'profile', label: 'Profil Saya', href: '/app/profil', icon: 'person' },
];

function logout() {
    router.post('/logout');
}
</script>

<template>
    <div class="min-h-screen bg-[#fff7ea]">
        <header class="border-b border-slate-200 bg-white">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link href="/" class="flex shrink-0 items-center gap-2 font-extrabold text-[#0d1b2a]">
                    <img :src="'/images/ployeehub-logo.svg'" alt="" class="h-9 w-9">
                    <span>PloyeeHub</span>
                </Link>
                <form action="/lowongan" method="get" class="hidden min-w-0 max-w-md flex-1 md:flex">
                    <label class="sr-only" for="workspace-search">Cari pekerjaan</label>
                    <input id="workspace-search" name="q" type="search" placeholder="Cari pekerjaan..."
                           class="min-w-0 flex-1 rounded-l-full border-slate-200 bg-slate-50 px-4 focus:border-[#3158a6] focus:ring-[#3158a6]">
                    <button type="submit" class="min-h-11 rounded-r-full bg-[#ff7417] px-5 font-bold text-[#0d1b2a]">
                        Cari
                    </button>
                </form>
                <div class="flex items-center gap-3">
                    <div class="min-w-0 text-right">
                        <span class="block max-w-36 truncate text-sm font-semibold text-slate-700">{{ user.name }}</span>
                        <span class="block text-[11px] font-semibold text-slate-500">Pencari Kerja</span>
                    </div>
                    <button type="button" @click="logout"
                            class="min-h-11 rounded-full border border-slate-200 px-4 text-sm font-bold text-slate-700 hover:bg-slate-50">
                        Keluar
                    </button>
                </div>
            </div>
        </header>

        <div class="mx-auto max-w-7xl lg:flex">
            <aside class="hidden w-64 shrink-0 border-r border-slate-200 bg-white lg:sticky lg:top-0 lg:block lg:h-screen">
                <nav aria-label="Navigasi ruang kerja" class="space-y-2 p-5">
                    <p class="mb-4 px-3 text-xs font-bold uppercase tracking-wider text-slate-400">Ruang Kerja</p>
                    <Link v-for="item in navigation" :key="item.key" :href="item.href"
                          :aria-current="active === item.key ? 'page' : undefined"
                          :class="active === item.key
                              ? 'bg-blue-50 text-[#3158a6]'
                              : 'text-slate-600 hover:bg-slate-50 hover:text-[#0d1b2a]'"
                          class="flex min-h-11 items-center gap-3 rounded-xl px-3 font-semibold transition">
                        <span class="material-symbols-outlined" aria-hidden="true">{{ item.icon }}</span>
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>
            </aside>

            <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
                <nav aria-label="Navigasi ruang kerja mobile" class="mb-5 grid grid-cols-2 gap-2 lg:hidden">
                    <Link v-for="item in navigation" :key="item.key" :href="item.href"
                          :aria-current="active === item.key ? 'page' : undefined"
                          :class="active === item.key ? 'bg-[#3158a6] text-white' : 'bg-white text-slate-700'"
                          class="flex min-h-11 items-center justify-center gap-2 rounded-xl px-2 text-sm font-bold shadow-sm">
                        <span class="material-symbols-outlined text-lg" aria-hidden="true">{{ item.icon }}</span>
                        <span>{{ item.label }}</span>
                    </Link>
                </nav>

                <p v-if="flash.success" role="status"
                   class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 font-semibold text-emerald-800">
                    {{ flash.success }}
                </p>
                <p v-if="flash.error" role="alert"
                   class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 font-semibold text-red-800">
                    {{ flash.error }}
                </p>
                <slot />
            </main>
        </div>
    </div>
</template>
