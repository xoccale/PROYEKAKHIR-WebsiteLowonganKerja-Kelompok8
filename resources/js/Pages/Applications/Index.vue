<script setup>
import { Link, router, useForm } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({
    applications: { type: Object, required: true },
    filters: { type: Object, required: true },
    stats: { type: Object, required: true },
});

const form = useForm({
    q: props.filters.q,
    status: props.filters.status,
    sort: props.filters.sort,
});

const statusOptions = [
    { value: '', label: 'Semua status' },
    { value: 'pending', label: 'Menunggu' },
    { value: 'reviewed', label: 'Ditinjau' },
    { value: 'interview', label: 'Wawancara' },
    { value: 'accepted', label: 'Diterima' },
    { value: 'rejected', label: 'Ditolak' },
];
const steps = [
    { key: 'pending', label: 'Dikirim' },
    { key: 'reviewed', label: 'Ditinjau' },
    { key: 'interview', label: 'Wawancara' },
    { key: 'decision', label: 'Keputusan' },
];

function search() {
    form.get('/app/lamaran', { preserveState: true, preserveScroll: true, replace: true });
}

function clearFilters() {
    router.get('/app/lamaran', {}, { preserveScroll: true, replace: true });
}

function stepData(application, step) {
    if (step.key === 'decision') {
        const decision = application.history.find((item) => ['accepted', 'rejected'].includes(item.status));
        return decision ? { done: true, ...decision } : { done: false, label: step.label, created_at: null };
    }

    const history = application.history.find((item) => item.status === step.key);
    return history
        ? { done: true, ...history }
        : { done: false, label: step.label, created_at: null };
}

function formatDate(value) {
    return value
        ? new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium' }).format(new Date(value))
        : 'Menunggu';
}
</script>

<template>
    <AppLayout active="applications">
        <header class="mb-6">
            <p class="font-semibold text-brand-blue">Perjalanan karier Anda</p>
            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Lamaran Saya</h1>
            <p class="mt-2 text-slate-600">Lihat status dan riwayat setiap lamaran.</p>
        </header>

        <section class="mb-6 grid grid-cols-2 gap-3 lg:grid-cols-4" aria-label="Ringkasan status lamaran">
            <article v-for="item in [
                { label: 'Total', value: stats.total },
                { label: 'Menunggu', value: stats.pending },
                { label: 'Diproses', value: stats.processing },
                { label: 'Diterima', value: stats.accepted },
            ]" :key="item.label" class="rounded-xl bg-white p-4 shadow-sm">
                <p class="text-sm font-semibold text-slate-500">{{ item.label }}</p>
                <p class="mt-1 text-2xl font-extrabold">{{ item.value }}</p>
            </article>
        </section>

        <form @submit.prevent="search" class="mb-6 grid gap-3 rounded-2xl bg-white p-4 shadow-sm md:grid-cols-[minmax(12rem,1fr)_12rem_12rem_auto_auto]">
            <label class="sr-only" for="application-search">Cari posisi atau perusahaan</label>
            <input id="application-search" v-model="form.q" type="search" placeholder="Cari posisi atau perusahaan"
                   class="min-h-11 rounded-xl border-slate-200">
            <label class="sr-only" for="application-status">Status</label>
            <select id="application-status" v-model="form.status" class="min-h-11 rounded-xl border-slate-200">
                <option v-for="option in statusOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
            </select>
            <label class="sr-only" for="application-sort">Urutkan</label>
            <select id="application-sort" v-model="form.sort" class="min-h-11 rounded-xl border-slate-200">
                <option value="newest">Terbaru</option>
                <option value="oldest">Terlama</option>
            </select>
            <button type="submit" :disabled="form.processing"
                    class="min-h-11 rounded-xl bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500 disabled:opacity-60">
                Terapkan
            </button>
            <button type="button" @click="clearFilters"
                    class="min-h-11 rounded-xl border border-slate-200 px-5 font-semibold hover:bg-surface-container-low">
                Reset
            </button>
        </form>

        <section v-if="applications.data.length" class="space-y-4">
            <article v-for="application in applications.data" :key="application.id" class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <a v-if="application.job.is_open" :href="`/lowongan/${application.job.slug}`"
                           class="text-lg font-extrabold text-brand-ink hover:text-brand-blue">
                            {{ application.job.title }}
                        </a>
                        <span v-else class="text-lg font-extrabold text-brand-ink">{{ application.job.title }}</span>
                        <p class="mt-1 text-sm text-slate-500">{{ application.job.company }}</p>
                    </div>
                    <span class="rounded-full bg-primary-fixed px-3 py-1 text-xs font-bold text-primary">
                        {{ application.status_label }}
                    </span>
                </div>

                <ol class="mt-6 grid grid-cols-2 gap-4 md:grid-cols-4">
                    <li v-for="step in steps" :key="step.key" class="relative">
                        <div class="flex items-center gap-2">
                            <span :class="stepData(application, step).done ? 'bg-primary-container text-white' : 'bg-slate-100 text-slate-400'"
                                  class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-bold">
                                <span v-if="stepData(application, step).done" class="material-symbols-outlined text-base" aria-hidden="true">check</span>
                                <span v-else>{{ steps.indexOf(step) + 1 }}</span>
                            </span>
                            <span :class="stepData(application, step).done ? 'font-bold text-brand-ink' : 'text-slate-500'"
                                  class="text-sm">{{ stepData(application, step).label }}</span>
                        </div>
                        <p class="ml-10 mt-1 text-xs text-slate-500">{{ formatDate(stepData(application, step).created_at) }}</p>
                    </li>
                </ol>
            </article>

            <nav aria-label="Halaman lamaran" class="flex items-center justify-between gap-3">
                <Link v-if="applications.prev_page_url" :href="applications.prev_page_url"
                      class="inline-flex min-h-11 items-center rounded-xl border border-primary px-4 font-semibold text-primary hover:bg-primary-fixed">
                    Sebelumnya
                </Link>
                <span v-else></span>
                <span class="text-sm text-slate-500">Halaman {{ applications.current_page }} dari {{ applications.last_page }}</span>
                <Link v-if="applications.next_page_url" :href="applications.next_page_url"
                      class="inline-flex min-h-11 items-center rounded-xl border border-primary px-4 font-semibold text-primary hover:bg-primary-fixed">
                    Berikutnya
                </Link>
                <span v-else></span>
            </nav>
        </section>

        <section v-else class="rounded-2xl bg-white p-8 text-center shadow-sm">
            <span class="material-symbols-outlined text-4xl text-primary" aria-hidden="true">work_history</span>
            <h2 class="mt-3 text-lg font-extrabold">Belum ada lamaran</h2>
            <p class="mt-2 text-slate-600">Lamaran yang sesuai dengan filter Anda akan tampil di sini.</p>
            <a href="/lowongan" class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                Cari pekerjaan
            </a>
        </section>
    </AppLayout>
</template>
