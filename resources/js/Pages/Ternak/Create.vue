<!--
  [PAGE-DESCRIPTION] Halaman 4 (/ternak/create): Pencatatan Peristiwa Ternak ramah jempol (Kelahiran auto +1, Kematian + Rekam Medis, Penjualan dengan proteksi SALE BLOCKER / Safe Lock Bintang Emas — Bab 6 Aturan 1 MPD v2).
  [CTRL+F ANCHOR] PAGE-TERNAK-MUTASI-CREATE
  [IMAGE-PLACEHOLDER] Menggunakan GoatBreedIcon ringan & Modal Peringatan Merah Bento Alert saat Sale Blocker terpicu.
-->

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import GoatBreedIcon from '@/Components/GoatBreedIcon.vue';
import {
    AlertOctagon,
    ArrowLeft,
    Baby,
    DollarSign,
    HeartCrack,
    Lock,
    Save,
    ShieldAlert,
    Star,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    activeGoats: {
        type: Array,
        default: () => [],
    },
    sires: {
        type: Array,
        default: () => [],
    },
    dams: {
        type: Array,
        default: () => [],
    },
    nextTagNumber: {
        type: String,
        default: 'KB-101',
    },
    lastRegisteredTag: {
        type: String,
        default: null,
    },
    todayDate: {
        type: String,
        required: true,
    },
    recentMutations: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();

const SALE_BLOCKER_WARNING = computed(() => t('ternak.safeLockMessage'));

const goatSearch = ref('');
const saleBlockerModalOpen = ref(false);

const form = useForm({
    event_type: 'kelahiran', // kelahiran | kematian | penjualan
    event_date: props.todayDate,
    // Kelahiran fields
    tag_number: props.nextTagNumber,
    name: '',
    breed: 'Saanen',
    gender: 'Betina',
    dam_id: '',
    sire_id: '',
    // Kematian / Penjualan target goat
    kambing_id: '',
    // Kematian fields
    diagnosis_category: 'lainnya',
    cause_of_death: '',
    // Penjualan fields
    price: '',
    // Shared notes
    notes: '',
});

const filteredSelectableGoats = computed(() => {
    const q = goatSearch.value.trim().toLowerCase();
    if (!q) return props.activeGoats;
    return props.activeGoats.filter(
        (g) => g.tag_number.toLowerCase().includes(q) || g.name.toLowerCase().includes(q)
    );
});

const selectedGoat = computed(() => {
    const id = Number(form.kambing_id);
    if (!id) return null;
    return props.activeGoats.find((g) => g.id === id) || null;
});

// [CTRL+F ANCHOR] LOGIC-FRONTEND-SALE-BLOCKER
const isSaleBlocked = computed(() => {
    return form.event_type === 'penjualan' && Boolean(selectedGoat.value?.is_superior_breeding);
});

watch(
    () => props.nextTagNumber,
    (latestTag) => {
        if (latestTag) {
            form.tag_number = latestTag;
        }
    }
);

watch(
    () => [form.event_type, form.kambing_id],
    () => {
        if (isSaleBlocked.value) {
            saleBlockerModalOpen.value = true;
        } else {
            saleBlockerModalOpen.value = false;
        }
    }
);

function selectEventType(type) {
    form.event_type = type;
    form.clearErrors();
    if (type === 'kelahiran') {
        saleBlockerModalOpen.value = false;
    }
}

function resetBlockedSelection() {
    form.kambing_id = '';
    saleBlockerModalOpen.value = false;
}

function submitMutation() {
    if (isSaleBlocked.value) {
        saleBlockerModalOpen.value = true;
        return;
    }

    form.post('/ternak/mutasi', {
        preserveScroll: true,
    });
}

function handleKeydown(event) {
    if (event.key === 'Escape' && saleBlockerModalOpen.value) {
        saleBlockerModalOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head :title="t('nav.mutasi')" />

    <AppLayout :page-title="t('nav.mutasi')">
        <!-- [CTRL+F ANCHOR] BENTO-MUTASI-ROOT -->
        <div class="w-full space-y-5">
            <!-- Header Bento Module -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:flex-row sm:items-center sm:p-5 md:p-6">
                <div class="space-y-1">
                    <!-- [CTRL+F ANCHOR] I18N-TERNAK-CREATE-HEADER -->
                    <nav class="flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400" aria-label="Breadcrumb">
                        <Link href="/ternak" class="transition hover:text-emerald-500">
                            {{ $t('ternak.eventBreadcrumbParent') }}
                        </Link>
                        <span>/</span>
                        <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $t('ternak.eventTitle') }}</span>
                    </nav>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $t('ternak.eventTitle') }}
                    </h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ $t('ternak.eventSubtitle') }}
                    </p>
                </div>

                <Link
                    href="/ternak"
                    class="inline-flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-white dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-600 sm:w-auto sm:text-sm"
                >
                    <ArrowLeft class="h-4 w-4" />
                    <span>{{ $t('common.backToCatalog') }}</span>
                </Link>
            </section>

            <!-- Main 2-Column Bento Workspace -->
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] FORM-MUTASI-TERNAK -->
                <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] sm:p-6 lg:col-span-8">
                    <!-- 3 Mutation Type Selector Buttons (Thumb-friendly h-12+) -->
                    <div class="mb-6">
                        <p class="mb-2.5 text-xs font-semibold tracking-wider text-slate-500 uppercase dark:text-slate-400">
                            {{ $t('ternak.eventStep1') }}
                        </p>
                        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3">
                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[52px] items-center gap-3 rounded-xl border px-4 py-3 text-start transition-colors',
                                    form.event_type === 'kelahiran'
                                        ? 'border-emerald-500 bg-emerald-50 text-emerald-800 dark:border-emerald-500/70 dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:text-white',
                                ]"
                                @click="selectEventType('kelahiran')"
                            >
                                <Baby class="h-5 w-5 shrink-0" />
                                <div>
                                    <p class="text-sm font-bold">{{ $t('ternak.eventBirth') }}</p>
                                    <p class="text-[11px] opacity-80">{{ $t('ternak.eventBirthSub') }}</p>
                                </div>
                            </button>

                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[52px] items-center gap-3 rounded-xl border px-4 py-3 text-start transition-colors',
                                    form.event_type === 'kematian'
                                        ? 'border-amber-500 bg-amber-50 text-amber-800 dark:border-amber-500/70 dark:bg-amber-500/15 dark:text-amber-300'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:text-white',
                                ]"
                                @click="selectEventType('kematian')"
                            >
                                <HeartCrack class="h-5 w-5 shrink-0" />
                                <div>
                                    <p class="text-sm font-bold">{{ $t('ternak.eventDeath') }}</p>
                                    <p class="text-[11px] opacity-80">{{ $t('ternak.eventDeathSub') }}</p>
                                </div>
                            </button>

                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[52px] items-center gap-3 rounded-xl border px-4 py-3 text-start transition-colors',
                                    form.event_type === 'penjualan'
                                        ? 'border-red-500 bg-red-50 text-red-800 dark:border-red-500/70 dark:bg-red-950/30 dark:text-red-300'
                                        : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:text-white',
                                ]"
                                @click="selectEventType('penjualan')"
                            >
                                <DollarSign class="h-5 w-5 shrink-0" />
                                <div>
                                    <p class="text-sm font-bold">{{ $t('ternak.eventSale') }}</p>
                                    <p class="text-[11px] opacity-80">{{ $t('ternak.eventSaleSub') }}</p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Inline Bento Sale Blocker Alert (Visible whenever blocked goat stays selected) -->
                    <div
                        v-if="isSaleBlocked"
                        class="mb-6 rounded-xl border border-red-500/60 bg-red-50 p-4 dark:bg-red-950/30"
                        role="alert"
                    >
                        <div class="flex items-start gap-3">
                            <AlertOctagon class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                            <div class="space-y-1.5">
                                <p class="text-sm font-bold text-red-800 dark:text-red-300">
                                    {{ SALE_BLOCKER_WARNING }}
                                </p>
                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <button
                                        type="button"
                                        class="text-xs font-bold text-red-700 underline hover:text-red-900 dark:text-red-300"
                                        @click="saleBlockerModalOpen = true"
                                    >
                                        {{ $t('ternak.viewAlertDetails') }}
                                    </button>
                                    <button
                                        type="button"
                                        class="text-xs font-bold text-slate-700 underline hover:text-slate-900 dark:text-slate-300"
                                        @click="resetBlockedSelection"
                                    >
                                        {{ $t('ternak.chooseOtherGoat') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form class="space-y-5" @submit.prevent="submitMutation">
                        <!-- SECTION A: KELAHIRAN (+1 POPULASI) -->
                        <template v-if="form.event_type === 'kelahiran'">
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <label for="tag_number" class="block text-xs font-bold text-slate-700 dark:text-slate-300">
                                            {{ $t('ternak.eartagNewLabel') }}
                                        </label>
                                        <button
                                            v-if="form.tag_number !== nextTagNumber"
                                            type="button"
                                            class="text-[11px] font-semibold text-emerald-600 hover:underline dark:text-emerald-400"
                                            @click="form.tag_number = nextTagNumber"
                                        >
                                            {{ $t('ternak.eartagUseAuto', { tag: nextTagNumber }) }}
                                        </button>
                                    </div>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-INPUT-EARTAG -->
                                    <input
                                        id="tag_number"
                                        v-model="form.tag_number"
                                        type="text"
                                        required
                                        :placeholder="nextTagNumber"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 font-mono text-sm font-semibold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827]"
                                    />
                                    <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ $t('ternak.eartagAutoHint') }}<span v-if="lastRegisteredTag"> ({{ lastRegisteredTag }})</span>.
                                    </p>
                                    <p v-if="form.errors.tag_number" class="mt-1 text-xs font-semibold text-red-500">
                                        {{ form.errors.tag_number }}
                                    </p>
                                </div>

                                <div>
                                    <label for="birth_date" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.birthDateLabel') }}
                                    </label>
                                    <input
                                        id="birth_date"
                                        v-model="form.event_date"
                                        type="date"
                                        required
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    />
                                    <p v-if="form.errors.event_date" class="mt-1 text-xs font-semibold text-red-500">
                                        {{ form.errors.event_date }}
                                    </p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="sm:col-span-1">
                                    <label for="goat_name" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.kidNameLabel') }}
                                    </label>
                                    <input
                                        id="goat_name"
                                        v-model="form.name"
                                        type="text"
                                        required
                                        :placeholder="$t('ternak.kidNamePlaceholder')"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                                    />
                                    <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-red-500">
                                        {{ form.errors.name }}
                                    </p>
                                </div>

                                <div>
                                    <label for="breed" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.breedLabel') }}
                                    </label>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-BREED -->
                                    <select
                                        id="breed"
                                        v-model="form.breed"
                                        required
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    >
                                        <option value="Saanen" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">Saanen</option>
                                        <option value="Sapera" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">Sapera</option>
                                        <option value="PE" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">PE (Peranakan Etawa)</option>
                                        <option value="Pigmi" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">Pigmi</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="gender" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.genderLabel') }}
                                    </label>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-GENDER -->
                                    <select
                                        id="gender"
                                        v-model="form.gender"
                                        required
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    >
                                        <option value="Betina" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.female') }}</option>
                                        <option value="Jantan" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.male') }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Optional Genetic Pedigree (Dam & Sire) -->
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="dam_id" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.damOptionalLabel') }}
                                    </label>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-DAM -->
                                    <select
                                        id="dam_id"
                                        v-model="form.dam_id"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    >
                                        <option value="" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.unknownOption') }}</option>
                                        <option
                                            v-for="dam in dams"
                                            :key="dam.id"
                                            :value="dam.id"
                                            class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                        >
                                            {{ dam.tag_number }} — {{ dam.name }} ({{ dam.breed }}){{ dam.is_superior_breeding ? ' ⭐' : '' }}
                                        </option>
                                    </select>
                                </div>

                                <div>
                                    <label for="sire_id" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.sireOptionalLabel') }}
                                    </label>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-SIRE -->
                                    <select
                                        id="sire_id"
                                        v-model="form.sire_id"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    >
                                        <option value="" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.unknownOption') }}</option>
                                        <option
                                            v-for="sire in sires"
                                            :key="sire.id"
                                            :value="sire.id"
                                            class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                        >
                                            {{ sire.tag_number }} — {{ sire.name }} ({{ sire.breed }})
                                        </option>
                                    </select>
                                </div>
                            </div>
                        </template>

                        <!-- SECTION B & C: KEMATIAN / PENJUALAN TARGET GOAT SELECTOR -->
                        <template v-else>
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <label for="target_kambing" class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.selectActiveGoatLabel') }}
                                    </label>
                                    <input
                                        v-model="goatSearch"
                                        type="search"
                                        :placeholder="$t('ternak.filterGoatPlaceholder')"
                                        class="h-9 w-full rounded-xl border border-slate-200 bg-white px-3 text-xs font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827] sm:w-56"
                                    />
                                </div>

                                <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-TARGET-GOAT -->
                                <select
                                    id="target_kambing"
                                    v-model="form.kambing_id"
                                    required
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                >
                                    <option value="" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.selectGoatPlaceholder') }}</option>
                                    <option
                                        v-for="goat in filteredSelectableGoats"
                                        :key="goat.id"
                                        :value="goat.id"
                                        class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                    >
                                        {{ goat.tag_number }} — {{ goat.name }} ({{ goat.breed }} • {{ goat.status }}){{ goat.is_superior_breeding ? ' ⭐ PARENT STOCK' : '' }}
                                    </option>
                                </select>
                                <p v-if="form.errors.kambing_id" class="text-xs font-semibold text-red-500">
                                    {{ form.errors.kambing_id }}
                                </p>

                                <!-- Selected Goat Summary Line -->
                                <div
                                    v-if="selectedGoat"
                                    class="flex items-center justify-between gap-3 border-y border-slate-100 py-3 dark:border-slate-800/80"
                                >
                                    <div class="flex items-center gap-3">
                                        <GoatBreedIcon :breed="selectedGoat.breed" size="md" />
                                        <div>
                                            <p class="text-sm font-bold text-slate-900 dark:text-white">
                                                {{ selectedGoat.tag_number }} &bull; {{ selectedGoat.name }}
                                            </p>
                                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                                {{ selectedGoat.breed }} &bull; {{ selectedGoat.gender }} &bull; {{ selectedGoat.status }}
                                            </p>
                                        </div>
                                    </div>
                                    <span
                                        v-if="selectedGoat.is_superior_breeding"
                                        class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 dark:text-amber-400"
                                    >
                                        <Star class="h-4 w-4 fill-amberGold-500 text-amberGold-500" />
                                        <span>{{ $t('ternak.goldStarLabel') }}</span>
                                    </span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label for="mutation_date" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.eventDateLabel') }}
                                    </label>
                                    <input
                                        id="mutation_date"
                                        v-model="form.event_date"
                                        type="date"
                                        required
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    />
                                    <p v-if="form.errors.event_date" class="mt-1 text-xs font-semibold text-red-500">
                                        {{ form.errors.event_date }}
                                    </p>
                                </div>

                                <!-- Price Input (Penjualan only) -->
                                <div v-if="form.event_type === 'penjualan'">
                                    <label for="sale_price" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.salePriceLabel') }}
                                    </label>
                                    <input
                                        id="sale_price"
                                        v-model="form.price"
                                        type="number"
                                        inputmode="numeric"
                                        min="0"
                                        step="50000"
                                        required
                                        :placeholder="$t('ternak.salePricePlaceholder')"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                                    />
                                    <p v-if="form.errors.price" class="mt-1 text-xs font-semibold text-red-500">
                                        {{ form.errors.price }}
                                    </p>
                                </div>

                                <!-- Diagnosis Category (Kematian only) -->
                                <div v-if="form.event_type === 'kematian'">
                                    <label for="diag_cat" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('ternak.deathCategoryLabel') }}
                                    </label>
                                    <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-DIAGNOSIS -->
                                    <select
                                        id="diag_cat"
                                        v-model="form.diagnosis_category"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                                    >
                                        <option value="kembung" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.deathCatBloat') }}</option>
                                        <option value="mastitis" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.deathCatMastitis') }}</option>
                                        <option value="lainnya" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('ternak.deathCatOther') }}</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Cause of Death (Kematian only) -->
                            <div v-if="form.event_type === 'kematian'">
                                <label for="cause_of_death" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('ternak.causeOfDeathLabel') }}
                                </label>
                                <textarea
                                    id="cause_of_death"
                                    v-model="form.cause_of_death"
                                    rows="3"
                                    required
                                    :placeholder="$t('ternak.causeOfDeathPlaceholder')"
                                    class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                                />
                                <p v-if="form.errors.cause_of_death" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ form.errors.cause_of_death }}
                                </p>
                            </div>
                        </template>

                        <!-- Shared Notes -->
                        <div>
                            <label for="notes" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('common.notesOptional') }}
                            </label>
                            <textarea
                                id="notes"
                                v-model="form.notes"
                                rows="2"
                                :placeholder="$t('ternak.eventNotesPlaceholder')"
                                class="w-full rounded-xl border border-slate-200 bg-white p-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                            />
                        </div>

                        <!-- [CTRL+F ANCHOR] MOBILE-FULLWIDTH-MUTASI-SUBMIT -->
                        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 dark:border-slate-800/80 sm:flex-row sm:items-center sm:justify-end">
                            <Link
                                href="/ternak"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800 sm:w-auto"
                            >
                                {{ $t('common.cancel') }}
                            </Link>

                            <button
                                type="submit"
                                :disabled="isSaleBlocked || form.processing"
                                :class="[
                                    'inline-flex min-h-[48px] w-full items-center justify-center gap-2 rounded-lg px-6 text-sm font-bold transition-colors focus:outline-none sm:w-auto',
                                    isSaleBlocked
                                        ? 'cursor-not-allowed border border-red-500/40 bg-red-950/30 text-red-400'
                                        : 'bg-forest-700 text-white hover:bg-forest-500 dark:bg-emerald-600 dark:hover:bg-emerald-500 disabled:opacity-60',
                                ]"
                            >
                                <Lock v-if="isSaleBlocked" class="h-4 w-4" />
                                <Save v-else class="h-4 w-4" />
                                <span v-if="isSaleBlocked">{{ $t('ternak.lockedSubmitBtn') }}</span>
                                <span v-else-if="form.processing">{{ $t('ternak.savingEventBtn') }}</span>
                                <span v-else>{{ $t('ternak.saveEventBtn') }}</span>
                            </button>
                        </div>
                    </form>
                </section>

                <!-- Right Bento Column: Sale Blocker Policy & Recent Mutations -->
                <aside class="space-y-4 lg:col-span-4">
                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                        <div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white">
                            <ShieldAlert class="h-4 w-4 text-amberGold-500" />
                            <span>{{ $t('ternak.policyTitle') }}</span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                            <strong class="text-amber-600 dark:text-amber-400">{{ SALE_BLOCKER_WARNING }}</strong>. {{ $t('ternak.policyDescSuffix') }}
                        </p>
                    </article>

                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                        <h3 class="mb-3 text-sm font-bold text-slate-900 dark:text-white">
                            {{ $t('ternak.recentEventsTitle') }}
                        </h3>
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <li
                                v-for="item in recentMutations"
                                :key="item.id"
                                class="py-2.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <Link
                                        :href="`/ternak/${item.kambing_id}`"
                                        class="truncate text-xs font-bold text-slate-900 hover:text-emerald-400 dark:text-white"
                                    >
                                        {{ item.tag_number }} &bull; {{ item.goat_name }}
                                    </Link>
                                    <span class="shrink-0 text-[11px] font-semibold text-emerald-600 uppercase dark:text-emerald-400">
                                        {{ item.event_type }}
                                    </span>
                                </div>
                                <p class="mt-0.5 line-clamp-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ item.event_date }} &bull; {{ item.notes || '-' }}
                                </p>
                            </li>
                        </ul>
                    </article>
                </aside>
            </div>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-SALE-BLOCKER-ALERT (Bold Red Bento Modal Alert — Bab 6 Aturan 1) -->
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
                    v-if="saleBlockerModalOpen && isSaleBlocked"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/85 p-4 backdrop-blur-sm"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="sale-blocker-title"
                    @click.self="saleBlockerModalOpen = false"
                >
                    <div class="w-full max-w-lg rounded-xl border border-red-500/60 bg-[#111827] p-6 text-slate-100 shadow-2xl">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-red-500/40 bg-red-950/50 text-red-400">
                                    <AlertOctagon class="h-6 w-6" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-400 uppercase">
                                        {{ $t('ternak.saleBlockerModalEyebrow') }}
                                    </p>
                                    <h3 id="sale-blocker-title" class="text-lg font-bold text-white">
                                        {{ $t('ternak.saleBlockerModalTitle') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-800 hover:text-white"
                                :aria-label="$t('common.close')"
                                @click="saleBlockerModalOpen = false"
                            >
                                <X class="h-5 w-5" />
                            </button>
                        </div>

                        <div class="mt-4 rounded-xl border border-red-500/40 bg-red-950/30 p-4">
                            <p class="text-sm font-bold leading-relaxed text-red-200">
                                {{ SALE_BLOCKER_WARNING }}
                            </p>
                        </div>

                        <div
                            v-if="selectedGoat"
                            class="mt-4 flex items-center justify-between border-y border-slate-800 py-3 text-xs"
                        >
                            <div>
                                <p class="font-bold text-white">
                                    {{ selectedGoat.tag_number }} &bull; {{ selectedGoat.name }}
                                </p>
                                <p class="text-slate-400">
                                    {{ $t('ternak.detailBreedPrefix') }} {{ selectedGoat.breed }} &bull; {{ selectedGoat.status }}
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 font-bold text-amber-400">
                                <Star class="h-4 w-4 fill-amberGold-500 text-amberGold-500" />
                                <span>{{ $t('ternak.goldStarLabel') }}</span>
                            </span>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                class="inline-flex h-11 items-center justify-center rounded-lg border border-slate-700 px-4 text-xs font-semibold text-slate-300 hover:bg-slate-800"
                                @click="saleBlockerModalOpen = false"
                            >
                                {{ $t('common.close') }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-11 items-center justify-center rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700"
                                @click="resetBlockedSelection"
                            >
                                {{ $t('ternak.chooseOtherRegularGoat') }}
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
