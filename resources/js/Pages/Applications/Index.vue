<script setup>
import { ref } from 'vue';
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
const selectedApplication = ref(null);
const activeDocument = ref(null);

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
function openDetail(application) {
    selectedApplication.value = application;
}

function closeDetail() {
    selectedApplication.value = null;
    activeDocument.value = null;
}

function showDocument(label, url, previewable, isImage) {
    if (previewable) {
        activeDocument.value = { label, url, isImage };
        return;
    }

    window.open(url, '_blank', 'noopener');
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
                    <div class="flex items-center gap-2">
                        <span class="rounded-full bg-primary-fixed px-3 py-1 text-xs font-bold text-primary">
                            {{ application.status_label }}
                        </span>
                        <button type="button" @click="openDetail(application)"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-slate-200 px-3 text-sm font-bold text-brand-blue hover:bg-blue-50">
                            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">description</span>
                            Detail
                        </button>
                    </div>
                </div>

                <ol class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-4">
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

                <div v-if="(application.status === 'interview' && application.interview_at) || application.recruiter_note" class="mt-5 space-y-2 rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                    <p v-if="application.status === 'interview' && application.interview_at" class="flex items-center gap-2 text-xs font-bold text-brand-blue">
                        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">calendar_month</span>
                        <span>Jadwal Wawancara: {{ formatDate(application.interview_at) }}</span>
                    </p>
                    <div v-if="application.recruiter_note" class="text-sm text-brand-ink">
                        <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Catatan Recruiter</p>
                        <p class="mt-1 whitespace-pre-line leading-6">{{ application.recruiter_note }}</p>
                    </div>
                </div>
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

        <div v-if="selectedApplication"
             class="fixed inset-0 z-50 flex items-end justify-center bg-brand-ink/50 p-0 sm:items-center sm:p-4"
             role="dialog" aria-modal="true" aria-labelledby="application-detail-title"
             @click.self="closeDetail">
            <section class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-t-2xl bg-white p-5 shadow-2xl sm:rounded-2xl sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-sm font-semibold text-brand-blue">{{ selectedApplication.job.company }}</p>
                        <h2 id="application-detail-title" class="mt-1 text-xl font-extrabold text-brand-ink">
                            Detail lamaran
                        </h2>
                        <p class="mt-1 text-sm text-slate-500">{{ selectedApplication.job.title }}</p>
                    </div>
                    <button type="button" @click="closeDetail"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-slate-100"
                            aria-label="Tutup detail lamaran">
                        <span class="material-symbols-outlined" aria-hidden="true">close</span>
                    </button>
                </div>

                <dl class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Email kontak</dt>
                        <dd class="mt-1 break-all font-semibold text-brand-ink">{{ selectedApplication.contact_email }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Nomor telepon</dt>
                        <dd class="mt-1 font-semibold text-brand-ink">{{ selectedApplication.contact_phone }}</dd>
                    </div>
                </dl>

                <section v-if="(selectedApplication.status === 'interview' && selectedApplication.interview_at) || selectedApplication.recruiter_note" class="mt-4 space-y-2 rounded-xl border border-blue-100 bg-blue-50/70 p-4">
                    <p v-if="selectedApplication.status === 'interview' && selectedApplication.interview_at" class="flex items-center gap-2 text-sm font-bold text-brand-blue">
                        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">calendar_month</span>
                        <span>Jadwal Wawancara: {{ formatDate(selectedApplication.interview_at) }}</span>
                    </p>
                    <div v-if="selectedApplication.recruiter_note">
                        <h3 class="text-sm font-bold text-brand-ink">Catatan Recruiter</h3>
                        <p class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ selectedApplication.recruiter_note }}</p>
                    </div>
                </section>

                <section class="mt-4 rounded-xl bg-slate-50 p-4">
                    <h3 class="text-sm font-bold text-brand-ink">Pesan pengantar</h3>
                    <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700">
                        {{ selectedApplication.cover_letter || 'Tidak diisi.' }}
                    </p>
                </section>

                <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-xl border border-slate-200 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">URL portofolio</dt>
                        <dd class="mt-2">
                            <a v-if="selectedApplication.portfolio_url"
                               :href="selectedApplication.portfolio_url" target="_blank" rel="noopener noreferrer"
                               class="break-all text-sm font-bold text-brand-blue hover:underline">
                                {{ selectedApplication.portfolio_url }}
                            </a>
                            <span v-else class="text-sm text-slate-500">Tidak diisi.</span>
                        </dd>
                    </div>
                    <div class="rounded-xl border border-slate-200 p-4">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Dokumen</dt>
                        <dd class="mt-2 space-y-2 text-sm">
                            <p v-if="!selectedApplication.has_cv" class="text-slate-500">CV tidak tersedia</p>
                            <button v-else type="button"
                                    @click="showDocument('CV', selectedApplication.documents.cv, selectedApplication.documents.cv_previewable, selectedApplication.documents.cv_is_image)"
                                    class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 font-semibold text-brand-blue hover:bg-blue-50">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                Lihat isi CV
                            </button>
                            <p v-if="!selectedApplication.has_document" class="text-slate-500">Tidak ada dokumen pendukung</p>
                            <button v-else type="button"
                                    @click="showDocument('Dokumen pendukung', selectedApplication.documents.supporting, selectedApplication.documents.supporting_previewable, selectedApplication.documents.supporting_is_image)"
                                    class="inline-flex min-h-10 items-center gap-2 rounded-lg px-2 font-semibold text-brand-blue hover:bg-blue-50">
                                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">visibility</span>
                                Lihat dokumen pendukung
                            </button>
                            <p v-if="(selectedApplication.has_cv && !selectedApplication.documents.cv_previewable) || (selectedApplication.has_document && !selectedApplication.documents.supporting_previewable)"
                               class="text-xs text-slate-500">
                                File Word akan diunduh karena tidak dapat ditampilkan langsung di browser.
                            </p>
                        </dd>
                    </div>
                </dl>

                <section v-if="activeDocument" class="mt-5 overflow-hidden rounded-xl border border-slate-200">
                    <div class="flex items-center justify-between gap-3 bg-slate-50 px-4 py-3">
                        <h3 class="font-bold text-brand-ink">{{ activeDocument.label }}</h3>
                        <button type="button" @click="activeDocument = null"
                                class="inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold text-slate-600 hover:bg-white">
                            Tutup pratinjau
                        </button>
                    </div>
                    <img v-if="activeDocument.isImage" :src="activeDocument.url" :alt="activeDocument.label"
                         class="mx-auto max-h-[60vh] max-w-full object-contain p-3">
                    <iframe v-else :src="activeDocument.url" :title="`Pratinjau ${activeDocument.label}`"
                            class="h-[60vh] w-full" loading="lazy"></iframe>
                </section>

                <div class="mt-6 flex justify-end">
                    <button type="button" @click="closeDetail"
                            class="inline-flex min-h-11 items-center rounded-xl bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                        Tutup
                    </button>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
