<script setup>
import { Link } from '@inertiajs/vue3';
import AppLayout from './Components/AppLayout.vue';

defineProps({
    stats: { type: Object, required: true },
    profileCompleteness: { type: Number, required: true },
    recentApplications: { type: Array, required: true },
    recommendedJobs: { type: Array, required: true },
    savedJobs: { type: Array, required: true },
});

const statCards = [
    { key: 'total', label: 'Total lamaran', icon: 'description', iconBg: 'bg-primary-fixed', iconColor: 'text-primary-container' },
    { key: 'pending', label: 'Menunggu', icon: 'schedule', iconBg: 'bg-surface-container-high', iconColor: 'text-primary-container' },
    { key: 'processing', label: 'Diproses', icon: 'rate_review', iconBg: 'bg-secondary-fixed', iconColor: 'text-secondary' },
    { key: 'accepted', label: 'Diterima', icon: 'task_alt', iconBg: 'bg-emerald-50', iconColor: 'text-emerald-700' },
];

function statusClass(status) {
    return {
        pending: 'bg-amber-100 text-amber-800',
        reviewed: 'bg-blue-100 text-blue-800',
        interview: 'bg-violet-100 text-violet-800',
        accepted: 'bg-emerald-100 text-emerald-800',
        rejected: 'bg-rose-100 text-rose-800',
    }[status] ?? 'bg-slate-100 text-slate-700';
}
</script>

<template>
    <AppLayout active="dashboard">
        <section class="mb-7 flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="font-semibold text-brand-blue">Ruang kerja pencari kerja</p>
                <h1 class="mt-1 text-2xl font-extrabold text-brand-ink sm:text-3xl">Selamat datang kembali, {{ $page.props.auth.user.name }}</h1>
                <p class="mt-2 text-slate-600">Pantau lamaran dan temukan langkah karier berikutnya.</p>
            </div>
            <a href="/lowongan"
               class="inline-flex min-h-11 items-center justify-center rounded-xl bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                Cari pekerjaan
            </a>
        </section>

        <section aria-label="Statistik lamaran" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <article v-for="item in statCards" :key="item.key" class="rounded-2xl bg-white p-5 shadow-sm">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-semibold text-slate-500">{{ item.label }}</p>
                    <span :class="[item.iconBg, item.iconColor]" class="flex h-10 w-10 items-center justify-center rounded-xl" aria-hidden="true">
                        <span class="material-symbols-outlined">{{ item.icon }}</span>
                    </span>
                </div>
                <p class="mt-3 text-3xl font-extrabold text-brand-ink">{{ stats[item.key] }}</p>
            </article>
        </section>

        <section class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1.5fr)_minmax(18rem,1fr)]">
            <div class="min-w-0 space-y-6">
                <article class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold">Lamaran terbaru</h2>
                            <p class="mt-1 text-sm text-slate-500">Perkembangan dari lamaran yang sudah dikirim.</p>
                        </div>
                        <Link href="/app/lamaran" class="font-bold text-brand-blue hover:underline">Lihat semua</Link>
                    </div>
                    <div v-if="recentApplications.length" class="mt-4 divide-y divide-slate-100">
                        <div v-for="application in recentApplications" :key="application.id"
                             class="flex flex-wrap items-center justify-between gap-3 py-4">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-bold text-brand-ink">{{ application.job.title }}</p>
                                <p class="mt-1 text-sm text-slate-500">{{ application.job.company }}</p>
                                <p v-if="application.recruiter_note" class="mt-1.5 line-clamp-2 text-xs text-brand-blue">
                                    Catatan: {{ application.recruiter_note }}
                                </p>
                            </div>
                            <span :class="statusClass(application.status)"
                                  class="rounded-full px-3 py-1 text-xs font-bold">{{ application.status_label }}</span>
                        </div>
                    </div>
                    <p v-else class="mt-5 rounded-xl bg-slate-50 p-4 text-sm text-slate-600">
                        Belum ada lamaran. Mulai dengan mencari lowongan yang sesuai.
                    </p>
                </article>

                <article class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-extrabold">Pilihan lowongan terbaru</h2>
                            <p class="mt-1 text-sm text-slate-500">Lowongan aktif dari perusahaan terverifikasi.</p>
                        </div>
                        <a href="/lowongan" class="font-bold text-brand-blue hover:underline">Jelajahi</a>
                    </div>
                    <div v-if="recommendedJobs.length" class="mt-4 grid gap-3 md:grid-cols-2">
                        <a v-for="job in recommendedJobs" :key="job.id" :href="`/lowongan/${job.slug}`"
                              class="rounded-xl border border-slate-100 p-4 transition hover:border-primary-fixed hover:bg-surface-container-low">
                            <p class="font-bold">{{ job.title }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ job.company.name }} · {{ job.location }}</p>
                            <p class="mt-3 text-xs font-semibold text-brand-blue">{{ job.employment_type }} · {{ job.work_system }}</p>
                        </a>
                    </div>
                    <p v-else class="mt-5 text-sm text-slate-600">Belum ada lowongan aktif yang tersedia.</p>
                </article>
            </div>

            <aside class="min-w-0 space-y-6">
                <article class="rounded-2xl bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="font-extrabold">Kelengkapan profil</h2>
                            <p class="mt-1 text-sm text-slate-500">Bantu recruiter mengenal Anda.</p>
                        </div>
                        <span class="text-2xl font-extrabold text-primary">{{ profileCompleteness }}%</span>
                    </div>
                    <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-brand-orange" :style="{ width: `${profileCompleteness}%` }"></div>
                    </div>
                    <Link href="/app/profil" class="mt-4 inline-flex min-h-11 items-center font-bold text-brand-blue hover:underline">
                        Lengkapi profil
                    </Link>
                </article>

                <article class="rounded-2xl bg-white p-5 shadow-sm">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-extrabold">Lowongan tersimpan</h2>
                        <Link href="/app/tersimpan" class="text-sm font-bold text-brand-blue hover:underline">Lihat semua</Link>
                    </div>
                    <div v-if="savedJobs.length" class="mt-3 divide-y divide-slate-100">
                        <a v-for="job in savedJobs.filter((item) => item.is_open)" :key="job.id"
                              :href="`/lowongan/${job.slug}`" class="block py-3">
                            <p class="font-semibold">{{ job.title }}</p>
                            <p class="mt-1 text-sm text-slate-500">{{ job.company.name }}</p>
                        </a>
                        <p v-if="!savedJobs.some((job) => job.is_open)" class="py-3 text-sm text-slate-500">
                            Simpanan yang sudah tidak aktif dapat dikelola di daftar tersimpan.
                        </p>
                    </div>
                    <p v-else class="mt-3 text-sm text-slate-600">Lowongan yang Anda simpan akan tampil di sini.</p>
                </article>
            </aside>
        </section>
    </AppLayout>
</template>
