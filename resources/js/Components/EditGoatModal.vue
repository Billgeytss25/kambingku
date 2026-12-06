<!--
  [PAGE-DESCRIPTION] Modal Bento interaktif "Edit Status & Data Ternak" untuk mengubah status siklus hidup kambing (Cempe/Dara, Perah Aktif, Bunting, Dalam Karantina, Pejantan), toggle Calon Indukan Unggul Bintang Emas (mengunci/membuka Sale Blocker), serta Bobot Badan & Lokasi Kandang.
  [CTRL+F ANCHOR] MODAL-EDIT-STATUS-TERNAK
  [IMAGE-PLACEHOLDER] Menggunakan GoatBreedIcon ringan sebagai identitas visual kambing pada header modal.
-->

<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import GoatBreedIcon from '@/Components/GoatBreedIcon.vue';
import { MapPin, Save, Scale, ShieldAlert, Star, X } from 'lucide-vue-next';

const { t } = useI18n();

const props = defineProps({
    open: {
        type: Boolean,
        default: false,
    },
    goat: {
        type: Object,
        default: null,
    },
});

const emit = defineEmits(['close']);

// [CTRL+F ANCHOR] I18N-EDIT-GOAT-MODAL-STATUS
const STATUS_OPTIONS = computed(() => [
    { value: 'Cempe Lepas Susu', label: t('ternak.statusKid') },
    { value: 'Perah Aktif', label: t('ternak.statusDairy') },
    { value: 'Bunting', label: t('ternak.statusPregnant') },
    { value: 'Karantina', label: t('ternak.statusQuarantine') },
    { value: 'Pejantan', label: t('ternak.statusBuck') },
]);

const form = useForm({
    name: '',
    status: 'Perah Aktif',
    is_superior_breeding: false,
    body_weight: '',
    barn_location: '',
});

function hydrateForm(goat) {
    if (!goat) return;
    const allowedValues = STATUS_OPTIONS.value.map((o) => o.value);
    form.name = goat.name || '';
    form.status = allowedValues.includes(goat.status) ? goat.status : 'Perah Aktif';
    form.is_superior_breeding = Boolean(goat.is_superior_breeding);
    form.body_weight = goat.body_weight !== null && goat.body_weight !== undefined ? String(goat.body_weight) : '';
    form.barn_location = goat.barn_location || '';
    form.clearErrors();
}

watch(
    () => [props.open, props.goat],
    ([isOpen, goat]) => {
        if (isOpen && goat) {
            hydrateForm(goat);
        }
        if (typeof document !== 'undefined') {
            document.body.style.overflow = isOpen ? 'hidden' : '';
        }
    },
    { immediate: true }
);

function closeModal() {
    if (form.processing) return;
    emit('close');
}

function submitUpdate() {
    if (!props.goat) return;
    form.patch(`/ternak/${props.goat.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            emit('close');
        },
    });
}

function handleKeydown(event) {
    if (event.key === 'Escape' && props.open) {
        closeModal();
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
    if (typeof document !== 'undefined') {
        document.body.style.overflow = '';
    }
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-150 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="open && goat"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                role="dialog"
                aria-modal="true"
                aria-labelledby="edit-goat-modal-title"
                @click.self="closeModal"
            >
                <!-- [CTRL+F ANCHOR] FORM-EDIT-STATUS-TERNAK-MODAL -->
                <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white text-slate-900 shadow-2xl dark:border-slate-800 dark:bg-[#111827] dark:text-slate-100">
                    <!-- Modal Header -->
                    <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800/80">
                        <div class="flex min-w-0 items-center gap-3">
                            <GoatBreedIcon :breed="goat.breed" size="md" />
                            <div class="min-w-0">
                                <p class="font-mono text-[11px] font-bold text-slate-500 dark:text-slate-400">
                                    {{ goat.tag_number }} &bull; {{ $t('ternak.detailBreedPrefix') }} {{ goat.breed }}
                                </p>
                                <h3 id="edit-goat-modal-title" class="truncate text-base font-bold text-slate-900 dark:text-white">
                                    {{ $t('ternak.editModalTitle', { name: goat.name }) }}
                                </h3>
                            </div>
                        </div>

                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                            :aria-label="$t('common.close')"
                            @click="closeModal"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Modal Form Body -->
                    <form class="space-y-4 p-5" @submit.prevent="submitUpdate">
                        <!-- Nama / Alias Kambing -->
                        <div>
                            <label
                                for="modal-goat-name"
                                class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                {{ $t('ternak.editNameLabel') }}
                            </label>
                            <input
                                id="modal-goat-name"
                                v-model="form.name"
                                type="text"
                                required
                                maxlength="100"
                                :placeholder="$t('ternak.editNamePlaceholder')"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm font-semibold text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-red-500">
                                {{ form.errors.name }}
                            </p>
                        </div>

                        <!-- A. Pilihan Status Fungsional -->
                        <div>
                            <label
                                for="modal-goat-status"
                                class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                {{ $t('ternak.editStatusLabel') }}
                            </label>
                            <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-MODAL-STATUS -->
                            <select
                                id="modal-goat-status"
                                v-model="form.status"
                                required
                                class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 text-sm font-semibold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                            >
                                <option
                                    v-for="opt in STATUS_OPTIONS"
                                    :key="opt.value"
                                    :value="opt.value"
                                    class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                            <p v-if="form.errors.status" class="mt-1 text-xs font-semibold text-red-500">
                                {{ form.errors.status }}
                            </p>
                        </div>

                        <!-- B. Toggle / Checkbox Indukan Unggul (Bintang Emas & Sale Blocker) -->
                        <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3.5 dark:border-amber-500/30 dark:bg-amber-950/15">
                            <label class="flex cursor-pointer items-start gap-3 select-none">
                                <input
                                    v-model="form.is_superior_breeding"
                                    type="checkbox"
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-amber-500 focus:ring-amber-500 dark:border-slate-600 dark:bg-slate-900"
                                />
                                <div class="space-y-1">
                                    <span class="flex items-center gap-1.5 text-sm font-bold text-slate-900 dark:text-white">
                                        <Star class="h-4 w-4 fill-amberGold-500 text-amberGold-500" />
                                        <span>{{ $t('ternak.editGoldStarTitle') }}</span>
                                    </span>
                                    <p class="flex items-start gap-1.5 text-xs leading-relaxed text-amber-800 dark:text-amber-300/90">
                                        <ShieldAlert class="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                        <span>{{ $t('ternak.editGoldStarHint') }}</span>
                                    </p>
                                </div>
                            </label>
                        </div>

                        <!-- C. Field Bobot Badan & Lokasi Kandang (Opsional) -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    for="modal-body-weight"
                                    class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    {{ $t('ternak.editWeightLabel') }} <span class="font-normal text-slate-400">{{ $t('common.optional') }}</span>
                                </label>
                                <div class="relative">
                                    <Scale class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        id="modal-body-weight"
                                        v-model="form.body_weight"
                                        type="number"
                                        inputmode="decimal"
                                        step="0.1"
                                        min="1"
                                        max="250"
                                        :placeholder="$t('ternak.editWeightPlaceholder')"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 ps-9 pe-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                                    />
                                </div>
                                <p v-if="form.errors.body_weight" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ form.errors.body_weight }}
                                </p>
                            </div>

                            <div>
                                <label
                                    for="modal-barn-location"
                                    class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300"
                                >
                                    {{ $t('ternak.editLocationLabel') }} <span class="font-normal text-slate-400">{{ $t('common.optional') }}</span>
                                </label>
                                <div class="relative">
                                    <MapPin class="pointer-events-none absolute start-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <input
                                        id="modal-barn-location"
                                        v-model="form.barn_location"
                                        type="text"
                                        maxlength="100"
                                        :placeholder="$t('ternak.editLocationPlaceholder')"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 ps-9 pe-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                                    />
                                </div>
                                <p v-if="form.errors.barn_location" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ form.errors.barn_location }}
                                </p>
                            </div>
                        </div>

                        <!-- D. Action Buttons -->
                        <div class="flex flex-col-reverse gap-2.5 border-t border-slate-200 pt-4 dark:border-slate-800/80 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="closeModal"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-lg bg-forest-700 px-5 text-xs font-bold text-white transition-colors hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                            >
                                <Save class="h-4 w-4" />
                                <span>{{ form.processing ? $t('common.saving') : $t('common.saveChanges') }}</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
