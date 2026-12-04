<script setup>
import { computed, onBeforeUnmount, ref } from 'vue';
import { router, useForm, usePage } from '@inertiajs/vue3';
import AppLayout from '../Components/AppLayout.vue';

const props = defineProps({
    profile: { type: Object, required: true },
    urls: { type: Object, required: true },
});

const page = usePage();
const form = useForm({
    name: page.props.auth.user.name,
    phone: props.profile.phone || page.props.auth.user.phone || '',
    location: props.profile.location,
    headline: props.profile.headline,
    bio: props.profile.bio,
    skills: props.profile.skills,
    education: props.profile.education,
    experience: props.profile.experience,
    portfolio_url: props.profile.portfolio_url,
    photo: null,
    cv: null,
});

const previewUrl = ref(null);
const displayedPhotoUrl = computed(() => previewUrl.value || props.profile.photo_url);

function onPhotoChange(event) {
    const file = event.target.files?.[0] ?? null;
    form.photo = file;

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }

    if (file) {
        previewUrl.value = URL.createObjectURL(file);
    }
}

onBeforeUnmount(() => {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});

function save() {
    form.transform((data) => ({ ...data, _method: 'put' })).post(props.urls.update, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            form.photo = null;
            if (previewUrl.value) {
                URL.revokeObjectURL(previewUrl.value);
                previewUrl.value = null;
            }
        },
    });
}

function deletePhoto() {
    router.delete(props.urls.deletePhoto, { preserveScroll: true });
}
</script>

<template>
    <AppLayout active="profile">
        <header class="mb-6">
            <p class="font-semibold text-brand-blue">Informasi profesional</p>
            <h1 class="mt-1 text-2xl font-extrabold sm:text-3xl">Profil Saya</h1>
            <p class="mt-2 text-slate-600">Perbarui informasi yang akan membantu recruiter mengenal Anda.</p>
        </header>

        <form @submit.prevent="save" class="space-y-6">
            <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-extrabold">Informasi dasar</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Nama lengkap</span>
                        <input v-model="form.name" type="text" autocomplete="name" required maxlength="255"
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.name" class="mt-1 block text-sm text-red-700">{{ form.errors.name }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Nomor telepon</span>
                        <input v-model="form.phone" type="tel" inputmode="numeric" minlength="10" maxlength="13" pattern="[0-9]{10,13}"
                               title="Masukkan 10 hingga 13 digit angka (contoh: 081234567890)."
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.phone" class="mt-1 block text-sm text-red-700">{{ form.errors.phone }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Lokasi</span>
                        <input v-model="form.location" type="text" maxlength="255"
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.location" class="mt-1 block text-sm text-red-700">{{ form.errors.location }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Headline profesional</span>
                        <input v-model="form.headline" type="text" maxlength="255"
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.headline" class="mt-1 block text-sm text-red-700">{{ form.errors.headline }}</span>
                    </label>
                    <label class="block md:col-span-2">
                        <span class="mb-1.5 block font-semibold">Tentang saya</span>
                        <textarea v-model="form.bio" rows="4" maxlength="3000"
                                  class="w-full rounded-xl border-slate-200"></textarea>
                        <span v-if="form.errors.bio" class="mt-1 block text-sm text-red-700">{{ form.errors.bio }}</span>
                    </label>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-extrabold">Keahlian dan pengalaman</h2>
                <div class="mt-5 grid gap-5 md:grid-cols-2">
                    <label class="block md:col-span-2">
                        <span class="mb-1.5 block font-semibold">Keahlian (pisahkan dengan koma)</span>
                        <input v-model="form.skills" type="text" maxlength="2000"
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.skills" class="mt-1 block text-sm text-red-700">{{ form.errors.skills }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Pendidikan</span>
                        <textarea v-model="form.education" rows="3" maxlength="255"
                                  class="w-full rounded-xl border-slate-200"></textarea>
                        <span v-if="form.errors.education" class="mt-1 block text-sm text-red-700">{{ form.errors.education }}</span>
                    </label>
                    <label class="block">
                        <span class="mb-1.5 block font-semibold">Pengalaman</span>
                        <textarea v-model="form.experience" rows="3" maxlength="3000"
                                  class="w-full rounded-xl border-slate-200"></textarea>
                        <span v-if="form.errors.experience" class="mt-1 block text-sm text-red-700">{{ form.errors.experience }}</span>
                    </label>
                    <label class="block md:col-span-2">
                        <span class="mb-1.5 block font-semibold">URL portofolio</span>
                        <input v-model="form.portfolio_url" type="url" maxlength="255" placeholder="https://"
                               class="min-h-11 w-full rounded-xl border-slate-200">
                        <span v-if="form.errors.portfolio_url" class="mt-1 block text-sm text-red-700">{{ form.errors.portfolio_url }}</span>
                    </label>
                </div>
            </section>

            <section class="rounded-2xl bg-white p-5 shadow-sm sm:p-6">
                <h2 class="text-lg font-extrabold">Foto dan CV</h2>
                <p class="mt-1 text-sm text-slate-500">Foto maks. 1 MB. CV PDF, DOC, atau DOCX maks. 2 MB.</p>
                <div class="mt-5 grid gap-6 md:grid-cols-2">
                    <div>
                        <div class="flex items-center gap-4">
                            <img v-if="displayedPhotoUrl" :src="displayedPhotoUrl" alt="Foto profil"
                                 class="h-16 w-16 rounded-full object-cover">
                            <span v-else class="inline-flex h-16 w-16 items-center justify-center rounded-full bg-primary-fixed text-xl font-bold text-primary">
                                {{ page.props.auth.user.name.split(/\s+/).slice(0, 2).map((part) => part[0] ?? '').join('').toUpperCase() }}
                            </span>
                            <button v-if="profile.photo_url" type="button" @click="deletePhoto"
                                    class="min-h-11 rounded-xl border border-slate-200 px-4 font-semibold hover:bg-surface-container-low">
                                Hapus foto
                            </button>
                        </div>
                        <label class="mt-4 block">
                            <span class="mb-1.5 block font-semibold">Unggah foto profil</span>
                            <input type="file" accept=".jpg,.jpeg,.png,.webp" @change="onPhotoChange"
                                   class="block w-full text-sm">
                            <span v-if="form.errors.photo" class="mt-1 block text-sm text-red-700">{{ form.errors.photo }}</span>
                        </label>
                    </div>
                    <div>
                        <p class="font-semibold">CV saat ini</p>
                        <a v-if="profile.has_cv" :href="urls.downloadCv"
                           class="mt-2 inline-flex min-h-11 items-center gap-2 font-bold text-brand-blue hover:underline">
                            <span class="material-symbols-outlined" aria-hidden="true">download</span>
                            Unduh CV tersimpan
                        </a>
                        <p v-else class="mt-2 text-sm text-slate-500">Belum ada CV yang diunggah.</p>
                        <label class="mt-4 block">
                            <span class="mb-1.5 block font-semibold">Ganti atau unggah CV</span>
                            <input type="file" accept=".pdf,.doc,.docx" @change="form.cv = $event.target.files?.[0] ?? null"
                                   class="block w-full text-sm">
                            <span v-if="form.errors.cv" class="mt-1 block text-sm text-red-700">{{ form.errors.cv }}</span>
                        </label>
                    </div>
                </div>
            </section>

            <div class="flex justify-end">
                <button type="submit" :disabled="form.processing"
                        class="inline-flex min-h-12 items-center justify-center rounded-xl bg-brand-orange px-7 font-extrabold text-brand-ink hover:bg-orange-500 disabled:opacity-60">
                    {{ form.processing ? 'Menyimpan...' : 'Simpan profil' }}
                </button>
            </div>
        </form>
    </AppLayout>
</template>
