<!--
  [PAGE-DESCRIPTION] Halaman Profil Pengguna (/profile): Clean Matte UI (#0B0F17 canvas / #111827 cards), avatar tajam (aspect-square + image-rendering: -webkit-optimize-contrast), unggah & pratinjau instan foto profil, dan Modal Preview Foto Fullscreen ala WhatsApp (bg-black/90 backdrop-blur-md).
  [CTRL+F ANCHOR] PAGE-USER-PROFILE
  [IMAGE-PLACEHOLDER]
    - Avatar Pengguna: profile.profile_photo_url (/storage/avatars/...) atau pratinjau lokal sebelum simpan
    - Lencana Kemitraan Goate Farm: /images/partners/logo_goate.jpeg
-->

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    ArrowLeft,
    Calendar,
    Camera,
    CheckCircle2,
    Eye,
    Mail,
    MessageCircle,
    Phone,
    Save,
    ShieldCheck,
    Trash2,
    Upload,
    User,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    profile: {
        type: Object,
        required: true,
    },
});

const { t } = useI18n();

const photoInput = ref(null);
const previewUrl = ref(null);
const localPhotoError = ref('');
const photoModalOpen = ref(false);

const form = useForm({
    name: props.profile.name || '',
    email: props.profile.email || '',
    phone: props.profile.phone || '',
    photo: null,
    remove_photo: false,
});

const isManager = computed(() => props.profile.role === 'manager_kandang');
const avatarInitials = computed(() => (form.name || props.profile.name || 'KK').trim().slice(0, 2).toUpperCase());

const displayedAvatarUrl = computed(() => {
    if (previewUrl.value) {
        return previewUrl.value;
    }
    if (form.remove_photo) {
        return null;
    }
    return props.profile.profile_photo_url || null;
});

function triggerFileSelect() {
    photoInput.value?.click();
}

function openPhotoModal() {
    if (displayedAvatarUrl.value) {
        photoModalOpen.value = true;
    }
}

function closePhotoModal() {
    photoModalOpen.value = false;
}

function handleAvatarClick() {
    if (displayedAvatarUrl.value) {
        openPhotoModal();
    } else {
        triggerFileSelect();
    }
}

function handlePhotoChange(event) {
    const file = event.target.files?.[0];
    localPhotoError.value = '';

    if (!file) {
        return;
    }

    const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/webp'];
    if (!allowedTypes.includes(file.type)) {
        localPhotoError.value = 'Format foto harus JPG, PNG, atau WEBP.';
        event.target.value = '';
        return;
    }

    if (file.size > 2 * 1024 * 1024) {
        localPhotoError.value = 'Ukuran file melebihi batas maksimal 2 MB.';
        event.target.value = '';
        return;
    }

    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }

    previewUrl.value = URL.createObjectURL(file);
    form.photo = file;
    form.remove_photo = false;
    form.clearErrors('photo');
}

function handleRemovePhoto() {
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
        previewUrl.value = null;
    }
    form.photo = null;
    form.remove_photo = true;
    photoModalOpen.value = false;
    localPhotoError.value = '';
    if (photoInput.value) {
        photoInput.value.value = '';
    }
}

function submitProfile() {
    form.post('/profile', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            if (previewUrl.value) {
                URL.revokeObjectURL(previewUrl.value);
                previewUrl.value = null;
            }
            form.photo = null;
            form.remove_photo = false;
            if (photoInput.value) {
                photoInput.value.value = '';
            }
        },
    });
}

function handleKeydown(event) {
    if (event.key === 'Escape' && photoModalOpen.value) {
        closePhotoModal();
    }
}

watch(photoModalOpen, (open) => {
    if (typeof document !== 'undefined') {
        document.body.style.overflow = open ? 'hidden' : '';
    }
});

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
    if (previewUrl.value) {
        URL.revokeObjectURL(previewUrl.value);
    }
});
</script>

<template>
    <Head :title="t('profile.title')" />

    <AppLayout :page-title="t('profile.title')">
        <div class="w-full space-y-6">
            <!-- Header Banner (Clean Matte Surface) -->
            <section class="rounded-2xl border border-forest-700 bg-forest-700 p-5 text-white dark:border-slate-800 dark:bg-[#111827] sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div class="space-y-1.5">
                        <h2 class="text-2xl font-extrabold tracking-tight text-white sm:text-3xl">
                            {{ t('profile.title') }}
                        </h2>
                        <p class="max-w-2xl text-sm leading-relaxed text-emerald-50/90 dark:text-slate-300">
                            {{ t('profile.subtitle') }}
                        </p>
                    </div>

                    <Link
                        href="/dashboard"
                        class="inline-flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 text-sm font-bold text-white transition-colors hover:bg-white/20 dark:border-slate-700 dark:bg-[#0B0F17] dark:text-slate-200 dark:hover:border-emerald-500/40 dark:hover:text-emerald-300 sm:w-auto"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        <span>{{ t('profile.backToDashboard') }}</span>
                    </Link>
                </div>
            </section>

            <!-- Profile Content Grid -->
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] COMPONENT-AVATAR-UPLOAD -->
                <aside class="space-y-4 lg:col-span-4">
                    <div class="rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-[#111827] sm:p-6">
                        <div class="flex flex-col items-center text-center">
                            <!-- Circular Avatar (Click photo to open WhatsApp Fullscreen Lightbox) -->
                            <div class="relative">
                                <button
                                    type="button"
                                    class="group relative flex h-28 w-28 items-center justify-center overflow-hidden rounded-full bg-forest-700 text-3xl font-extrabold text-white ring-4 ring-emerald-500/25 transition hover:ring-emerald-500/50 focus:outline-none dark:bg-emerald-500/15 dark:text-emerald-300"
                                    :title="displayedAvatarUrl ? t('profile.viewPhoto') : t('profile.uploadPhoto')"
                                    :aria-label="displayedAvatarUrl ? t('profile.viewPhoto') : t('profile.uploadPhoto')"
                                    @click="handleAvatarClick"
                                >
                                    <!-- [CTRL+F ANCHOR] AVATAR-PROFILE-PAGE -->
                                    <!-- [IMAGE-PLACEHOLDER] Lingkaran Foto Profil Avatar / Pratinjau Instan -->
                                    <img
                                        v-if="displayedAvatarUrl"
                                        :src="displayedAvatarUrl"
                                        :alt="form.name || profile.name"
                                        class="h-28 w-28 rounded-full object-cover object-center shrink-0 aspect-square"
                                        style="image-rendering: -webkit-optimize-contrast;"
                                    />
                                    <span v-else>{{ avatarInitials }}</span>

                                    <span class="absolute inset-0 flex items-center justify-center bg-black/45 opacity-0 transition group-hover:opacity-100">
                                        <Eye v-if="displayedAvatarUrl" class="h-7 w-7 text-white" />
                                        <Camera v-else class="h-7 w-7 text-white" />
                                    </span>
                                </button>

                                <!-- Quick Camera Upload Button -->
                                <button
                                    type="button"
                                    class="absolute bottom-0 end-0 inline-flex h-9 w-9 items-center justify-center rounded-full border-2 border-white bg-forest-700 text-white transition hover:bg-forest-500 dark:border-[#111827] dark:bg-emerald-500 dark:text-slate-950 dark:hover:bg-emerald-400"
                                    :title="displayedAvatarUrl ? t('profile.changePhoto') : t('profile.uploadPhoto')"
                                    @click="triggerFileSelect"
                                >
                                    <Camera class="h-4 w-4" />
                                </button>
                            </div>

                            <input
                                ref="photoInput"
                                type="file"
                                accept="image/jpeg,image/png,image/jpg,image/webp"
                                class="hidden"
                                @change="handlePhotoChange"
                            />

                            <!-- Action Buttons: View Photo (Lightbox), Upload/Change Photo, Remove Photo -->
                            <div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                                <button
                                    v-if="displayedAvatarUrl"
                                    type="button"
                                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-[#0B0F17] dark:text-slate-200 dark:hover:border-slate-600"
                                    @click="openPhotoModal"
                                >
                                    <Eye class="h-3.5 w-3.5" />
                                    <span>{{ t('profile.viewPhoto') }}</span>
                                </button>

                                <button
                                    type="button"
                                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-forest-200 bg-forest-50 px-3.5 py-2 text-xs font-bold text-forest-700 transition-colors hover:bg-forest-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/20"
                                    @click="triggerFileSelect"
                                >
                                    <Upload class="h-3.5 w-3.5" />
                                    <span>{{ displayedAvatarUrl ? t('profile.changePhoto') : t('profile.uploadPhoto') }}</span>
                                </button>

                                <button
                                    v-if="displayedAvatarUrl"
                                    type="button"
                                    class="inline-flex min-h-[40px] items-center gap-1.5 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-bold text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/30 dark:bg-red-500/10 dark:text-red-400 dark:hover:bg-red-500/20"
                                    @click="handleRemovePhoto"
                                >
                                    <Trash2 class="h-3.5 w-3.5" />
                                    <span>{{ t('profile.removePhoto') }}</span>
                                </button>
                            </div>

                            <p class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ t('profile.photoHint') }}
                            </p>

                            <p
                                v-if="previewUrl"
                                class="mt-2 rounded-xl bg-amberGold-500/15 px-3 py-1.5 text-[11px] font-bold text-amber-800 dark:text-amber-300"
                            >
                                {{ t('profile.photoPreviewReady') }}
                            </p>

                            <p
                                v-if="localPhotoError || form.errors.photo"
                                class="mt-2 text-xs font-semibold text-red-600 dark:text-red-400"
                            >
                                {{ localPhotoError || form.errors.photo }}
                            </p>

                            <h3 class="mt-4 text-lg font-extrabold text-slate-900 dark:text-white">
                                {{ form.name || profile.name }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ form.email || profile.email }}
                            </p>

                            <span class="mt-3 inline-flex items-center gap-1.5 rounded-full bg-forest-100 px-3 py-1 text-xs font-bold text-forest-700 dark:border dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-400">
                                <ShieldCheck class="h-3.5 w-3.5" />
                                {{ isManager ? t('nav.roleManager') : t('nav.roleOwner') }}
                            </span>
                        </div>

                        <div class="mt-6 space-y-3 border-t border-slate-100 pt-5 text-xs dark:border-slate-800">
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex items-center gap-1.5 font-semibold text-slate-500 dark:text-slate-400">
                                    <Calendar class="h-4 w-4 text-forest-500 dark:text-emerald-400" />
                                    {{ t('profile.joinedLabel') }}
                                </span>
                                <span class="font-bold text-slate-800 dark:text-slate-200">{{ profile.joined_at }}</span>
                            </div>

                            <div
                                :class="[
                                    'flex items-center gap-2 rounded-xl p-3 font-bold',
                                    form.phone
                                        ? 'bg-emerald-50 text-forest-700 dark:border dark:border-emerald-500/20 dark:bg-emerald-500/10 dark:text-emerald-300'
                                        : 'bg-amber-50 text-amber-800 dark:border dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300',
                                ]"
                            >
                                <CheckCircle2 v-if="form.phone" class="h-4 w-4 shrink-0 text-forest-500 dark:text-emerald-400" />
                                <MessageCircle v-else class="h-4 w-4 shrink-0 text-amberGold-500" />
                                <div class="min-w-0">
                                    <p class="truncate">
                                        {{ form.phone ? t('profile.waStatusActive') : t('profile.waStatusEmpty') }}
                                    </p>
                                    <p v-if="form.phone" class="truncate text-[11px] font-semibold opacity-80">
                                        {{ form.phone }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Partner Identity Footer -->
                        <div class="mt-5 flex items-center gap-3 rounded-xl border border-slate-200/80 bg-forest-50/70 p-3 dark:border-slate-800 dark:bg-[#0B0F17]">
                            <!-- [IMAGE-PLACEHOLDER] Lencana Mitra Goate Farm: /images/partners/logo_goate.jpeg -->
                            <img
                                src="/images/partners/logo_goate.jpeg"
                                alt="Logo Mitra Goate Farm Cirebon"
                                class="h-11 w-11 shrink-0 rounded-xl border border-amberGold-500/70 object-cover"
                            />
                            <div class="min-w-0">
                                <p class="truncate text-xs font-extrabold text-slate-900 dark:text-white">
                                    Goate Farm (Bianglala Farm)
                                </p>
                                <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ t('app.partnerLocation') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </aside>

                <!-- [CTRL+F ANCHOR] FORM-EDIT-PROFILE -->
                <section class="rounded-2xl border border-slate-200/90 bg-white p-5 dark:border-slate-800 dark:bg-[#111827] sm:p-7 lg:col-span-8">
                    <div class="mb-6">
                        <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">
                            {{ t('profile.formTitle') }}
                        </h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500 dark:text-slate-400 sm:text-sm">
                            {{ t('profile.formSubtitle') }}
                        </p>
                    </div>

                    <form class="space-y-5" @submit.prevent="submitProfile">
                        <!-- Nama Lengkap -->
                        <div>
                            <label
                                for="profile-name"
                                class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200"
                            >
                                {{ t('profile.nameLabel') }}
                            </label>
                            <div class="relative">
                                <User class="pointer-events-none absolute start-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="profile-name"
                                    v-model="form.name"
                                    type="text"
                                    required
                                    autocomplete="name"
                                    :placeholder="t('profile.namePlaceholder')"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white ps-11 pe-4 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20 focus:outline-none dark:border-slate-700 dark:bg-[#0B0F17] dark:text-white dark:placeholder-slate-500 dark:focus:border-emerald-500"
                                />
                            </div>
                            <p v-if="form.errors.name" class="mt-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- Email Aktif -->
                        <div>
                            <label
                                for="profile-email"
                                class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200"
                            >
                                {{ t('profile.emailLabel') }}
                            </label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute start-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="profile-email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autocomplete="email"
                                    :placeholder="t('profile.emailPlaceholder')"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white ps-11 pe-4 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20 focus:outline-none dark:border-slate-700 dark:bg-[#0B0F17] dark:text-white dark:placeholder-slate-500 dark:focus:border-emerald-500"
                                />
                            </div>
                            <p v-if="form.errors.email" class="mt-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Nomor HP / WhatsApp -->
                        <div>
                            <label
                                for="profile-phone"
                                class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200"
                            >
                                {{ t('profile.phoneLabel') }}
                            </label>
                            <div class="relative">
                                <Phone class="pointer-events-none absolute start-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-forest-500 dark:text-emerald-400" />
                                <input
                                    id="profile-phone"
                                    v-model="form.phone"
                                    type="tel"
                                    inputmode="tel"
                                    autocomplete="tel"
                                    :placeholder="t('profile.phonePlaceholder')"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white ps-11 pe-4 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20 focus:outline-none dark:border-slate-700 dark:bg-[#0B0F17] dark:text-white dark:placeholder-slate-500 dark:focus:border-emerald-500"
                                />
                            </div>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ t('profile.phoneHelp') }}
                            </p>
                            <p v-if="form.errors.phone" class="mt-1 text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ form.errors.phone }}
                            </p>
                        </div>

                        <!-- [CTRL+F ANCHOR] MOBILE-FULLWIDTH-PROFILE-SUBMIT -->
                        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-end">
                            <Link
                                href="/dashboard"
                                class="inline-flex min-h-[48px] w-full items-center justify-center rounded-xl border border-slate-300 px-5 text-sm font-bold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 sm:w-auto"
                            >
                                {{ t('profile.backToDashboard') }}
                            </Link>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-xl bg-forest-700 px-6 text-sm font-extrabold text-white transition-colors hover:bg-forest-500 focus:ring-2 focus:ring-forest-500/40 focus:outline-none disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500 sm:w-auto"
                            >
                                <Save class="h-4 w-4" />
                                <span>{{ form.processing ? t('profile.saving') : t('profile.saveButton') }}</span>
                            </button>
                        </div>
                    </form>
                </section>
            </div>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-AVATAR-LIGHTBOX (WhatsApp-Style Fullscreen Photo Preview) -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="photoModalOpen && displayedAvatarUrl"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/90 p-4 backdrop-blur-md"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="form.name || profile.name"
                    @click.self="closePhotoModal"
                >
                    <!-- Top Bar Caption & Floating Close (X) Button -->
                    <div class="fixed inset-x-0 top-0 z-10 flex items-center justify-between px-4 py-4 sm:px-6">
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-white sm:text-base">
                                {{ form.name || profile.name }}
                            </p>
                            <p class="truncate text-xs text-slate-400">
                                {{ isManager ? t('nav.roleManager') : t('nav.roleOwner') }}
                            </p>
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-slate-700 bg-slate-900/90 text-white transition hover:bg-slate-800 focus:outline-none"
                            :title="t('profile.closePreview')"
                            :aria-label="t('profile.closePreview')"
                            @click="closePhotoModal"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Full-Resolution Centered Profile Image -->
                    <div class="flex flex-col items-center justify-center">
                        <!-- [IMAGE-PLACEHOLDER] Pratinjau Fullscreen Foto Profil Resolusi Asli -->
                        <img
                            :src="displayedAvatarUrl"
                            :alt="form.name || profile.name"
                            class="max-h-[80vh] w-full max-w-md rounded-2xl border border-slate-700 bg-[#0B0F17] object-contain shadow-2xl"
                            style="image-rendering: -webkit-optimize-contrast;"
                        />
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
