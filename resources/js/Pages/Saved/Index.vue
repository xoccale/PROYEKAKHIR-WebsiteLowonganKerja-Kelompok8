<script setup>
import { Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppLayout from '../Components/AppLayout.vue';

defineProps({
    jobs: { type: Object, required: true },
});

const removingId = ref(null);

function remove(job) {
    removingId.value = job.id;
    router.delete(job.remove_url, {
        preserveScroll: true,
        onFinish: () => {
            removingId.value = null;
        },
    });
}
</script>

<template>
    <AppLayout active="saved">
        <header class="mb-6">
            <p class="font-semibold text-brand-blue">Daftar pilihan Anda</p>
            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Lowongan Tersimpan</h1>
            <p class="mt-2 text-slate-600">Kelola lowongan yang ingin Anda tinjau kembali.</p>
        </header>

        <section v-if="jobs.data.length" class="space-y-4">
            <article v-for="job in jobs.data" :key="job.id"
                     class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm sm:flex-row sm:items-center">
                <span class="inline-flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-primary-fixed text-lg font-extrabold text-primary">
                    <img v-if="job.company.logo_url" :src="job.company.logo_url" :alt="`Logo ${job.company.name}`"
                         class="h-full w-full object-cover">
                    <span v-else aria-hidden="true">{{ job.company.name.split(/\s+/).slice(0, 2).map((part) => part[0] ?? '').join('').toUpperCase() }}</span>
                </span>
                <div class="min-w-0 flex-1">
                    <a v-if="job.is_open" :href="`/lowongan/${job.slug}`"
                          class="text-lg font-extrabold text-brand-ink hover:text-brand-blue">
                        {{ job.title }}
                    </a>
                    <p v-else class="text-lg font-extrabold text-brand-ink">{{ job.title }}</p>
                    <p class="mt-1 text-sm text-slate-500">{{ job.company.name }} · {{ job.location }}</p>
                    <div class="mt-2 flex flex-wrap gap-2 text-xs font-semibold text-slate-600">
                        <span>{{ job.employment_type }}</span>
                        <span aria-hidden="true">·</span>
                        <span>{{ job.work_system }}</span>
                        <span v-if="job.salary" aria-hidden="true">·</span>
                        <span v-if="job.salary">{{ job.salary }}</span>
                        <span v-if="!job.is_open" class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-600">
                            Tidak aktif
                        </span>
                    </div>
                </div>
                <button type="button" :disabled="removingId === job.id" @click="remove(job)"
                        class="inline-flex min-h-11 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-200 px-4 font-bold text-slate-700 hover:bg-surface-container-low disabled:opacity-60">
                    <span class="material-symbols-outlined text-lg" aria-hidden="true">bookmark_remove</span>
                    {{ removingId === job.id ? 'Menghapus...' : 'Hapus simpanan' }}
                </button>
            </article>

            <nav aria-label="Halaman lowongan tersimpan" class="flex items-center justify-between gap-3">
                <Link v-if="jobs.prev_page_url" :href="jobs.prev_page_url"
                      class="inline-flex min-h-11 items-center rounded-xl border border-primary px-4 font-semibold text-primary hover:bg-primary-fixed">
                    Sebelumnya
                </Link>
                <span v-else></span>
                <span class="text-sm text-slate-500">Halaman {{ jobs.current_page }} dari {{ jobs.last_page }}</span>
                <Link v-if="jobs.next_page_url" :href="jobs.next_page_url"
                      class="inline-flex min-h-11 items-center rounded-xl border border-primary px-4 font-semibold text-primary hover:bg-primary-fixed">
                    Berikutnya
                </Link>
                <span v-else></span>
            </nav>
        </section>

        <section v-else class="rounded-2xl bg-white p-8 text-center shadow-sm">
            <span class="material-symbols-outlined text-4xl text-primary" aria-hidden="true">bookmark_border</span>
            <h2 class="mt-3 text-lg font-extrabold">Belum ada lowongan tersimpan</h2>
            <p class="mt-2 text-slate-600">Simpan lowongan yang menarik agar mudah ditemukan kembali.</p>
            <a href="/lowongan" class="mt-5 inline-flex min-h-11 items-center rounded-xl bg-brand-orange px-5 font-bold text-brand-ink hover:bg-orange-500">
                Cari pekerjaan
            </a>
        </section>
    </AppLayout>
</template>
