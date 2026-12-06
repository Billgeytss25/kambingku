<!--
  [PAGE-DESCRIPTION] Halaman 3 (/ternak): Katalog & Inventaris Ternak Goate Farm berbasis Icon-Based UI ringan (Bento Grid Modular Minimalist, pencarian Eartag/Nama instan, filter multi-kategori Ras & Indukan Bintang Emas, Safe Lock Parent Stock, serta link ke Profil Detail & Pencatatan Peristiwa Ternak).
  [CTRL+F ANCHOR] PAGE-TERNAK-CATALOG
  [IMAGE-PLACEHOLDER] Menggunakan GoatBreedIcon (siluet SVG ringan) untuk menjaga performa muat < 2 detik di seluruh perangkat.
-->

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import EditGoatModal from '@/Components/EditGoatModal.vue';
import GoatBreedIcon from '@/Components/GoatBreedIcon.vue';
import {
    AlertTriangle,
    ArrowUpRight,
    ClipboardPlus,
    Filter,
    Lock,
    Pencil,
    Search,
    ShieldAlert,
    Star,
    Trash2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    goats: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        required: true,
    },
});

const { t } = useI18n();
const page = usePage();

const isManager = computed(() => page.props.auth?.user?.role === 'manager_kandang');

// [CTRL+F ANCHOR] SAFE-LOCK-OFFICIAL-COPY
const SAFE_LOCK_MESSAGE = computed(() => t('ternak.safeLockMessage'));

// [CTRL+F ANCHOR] STATE-SEARCH-AND-FILTER
const searchQuery = ref('');
const selectedBreed = ref('all');
const selectedStatusFilter = ref('all'); // all | superior | Perah Aktif | Bunting | Karantina | Pejantan | Cempe Lepas Susu | inactive
const currentPage = ref(1);
const perPage = ref(25);
const editingGoat = ref(null);
const safeLockModalGoat = ref(null);

// [CTRL+F ANCHOR] STATE-BULK-SELECT-AND-DELETE
const selectedIds = ref([]);
const deletingGoat = ref(null);
const bulkDeleteModalOpen = ref(false);
const deleteProcessing = ref(false);

const breedTabs = computed(() => {
    const saanen = Number(props.stats.breeds?.Saanen ?? 0);
    const sapera = Number(props.stats.breeds?.Sapera ?? 0);
    const pe = Number(props.stats.breeds?.PE ?? 0);
    const pigmi = Number(props.stats.breeds?.Pigmi ?? 0);

    return [
        { key: 'all', label: t('ternak.allBreeds'), count: saanen + sapera + pe + pigmi },
        { key: 'Saanen', label: 'Saanen', count: saanen },
        { key: 'Sapera', label: 'Sapera', count: sapera },
        { key: 'PE', label: 'PE', count: pe },
        { key: 'Pigmi', label: 'Pigmi', count: pigmi },
    ];
});

// [CTRL+F ANCHOR] FILTER-STATUS-OPTIONS-SYNCED
const statusOptions = computed(() => [
    { key: 'all', label: t('ternak.allStatus') },
    { key: 'superior', label: t('ternak.statusSuperiorFilter', { count: props.stats.superior }) },
    { key: 'Perah Aktif', label: t('ternak.statusDairy') },
    { key: 'Bunting', label: t('ternak.statusPregnant') },
    { key: 'Karantina', label: t('ternak.statusQuarantine') },
    { key: 'Pejantan', label: t('ternak.statusBuck') },
    { key: 'Cempe Lepas Susu', label: t('ternak.statusKid') },
    { key: 'inactive', label: t('ternak.statusInactive') },
]);

function displayStatusLabel(status) {
    if (status === 'Cempe Lepas Susu') return t('ternak.statusKid');
    if (status === 'Perah Aktif') return t('ternak.statusDairy');
    if (status === 'Bunting') return t('ternak.statusPregnant');
    if (status === 'Karantina') return t('ternak.statusQuarantine');
    if (status === 'Pejantan') return t('ternak.statusBuck');
    return status;
}

function openEditModal(goat) {
    editingGoat.value = goat;
}

function closeEditModal() {
    editingGoat.value = null;
}

const filteredGoats = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();

    return props.goats.filter((goat) => {
        if (q) {
            const matchTag = goat.tag_number.toLowerCase().includes(q);
            const matchName = goat.name.toLowerCase().includes(q);
            if (!matchTag && !matchName) {
                return false;
            }
        }

        if (selectedBreed.value !== 'all' && goat.breed !== selectedBreed.value) {
            return false;
        }

        if (selectedStatusFilter.value === 'superior') {
            if (!goat.is_active || !goat.is_superior_breeding) return false;
        } else if (selectedStatusFilter.value === 'inactive') {
            if (goat.is_active) return false;
        } else if (selectedStatusFilter.value !== 'all') {
            if (goat.status !== selectedStatusFilter.value) return false;
        } else {
            // Default "Semua Status" menampilkan murni ternak aktif agar sinkron dengan KPI Populasi Aktif & badge ras
            if (!goat.is_active) return false;
        }

        return true;
    });
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredGoats.value.length / perPage.value)));

const paginatedGoats = computed(() => {
    if (perPage.value >= filteredGoats.value.length) {
        return filteredGoats.value;
    }
    const start = (currentPage.value - 1) * perPage.value;
    return filteredGoats.value.slice(start, start + perPage.value);
});

watch([searchQuery, selectedBreed, selectedStatusFilter, perPage], () => {
    currentPage.value = 1;
});

watch(
    () => props.goats,
    (latestGoats) => {
        const validSet = new Set(latestGoats.map((g) => g.id));
        selectedIds.value = selectedIds.value.filter((id) => validSet.has(id));
    }
);

const paginatedIds = computed(() => paginatedGoats.value.map((g) => g.id));

const isAllPageSelected = computed(() => {
    return (
        paginatedIds.value.length > 0 &&
        paginatedIds.value.every((id) => selectedIds.value.includes(id))
    );
});

const isSomePageSelected = computed(() => {
    return (
        paginatedIds.value.some((id) => selectedIds.value.includes(id)) &&
        !isAllPageSelected.value
    );
});

function toggleSelectAllPage(event) {
    const checked = event.target.checked;
    if (checked) {
        const merged = new Set([...selectedIds.value, ...paginatedIds.value]);
        selectedIds.value = Array.from(merged);
    } else {
        const pageSet = new Set(paginatedIds.value);
        selectedIds.value = selectedIds.value.filter((id) => !pageSet.has(id));
    }
}

function toggleSelectGoat(id) {
    if (selectedIds.value.includes(id)) {
        selectedIds.value = selectedIds.value.filter((item) => item !== id);
    } else {
        selectedIds.value = [...selectedIds.value, id];
    }
}

function clearSelection() {
    selectedIds.value = [];
}

function openSingleDeleteModal(goat) {
    deletingGoat.value = goat;
}

function closeSingleDeleteModal() {
    if (deleteProcessing.value) return;
    deletingGoat.value = null;
}

function confirmSingleDelete() {
    if (!deletingGoat.value) return;
    const targetId = deletingGoat.value.id;
    deleteProcessing.value = true;

    router.delete(`/ternak/${targetId}`, {
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = selectedIds.value.filter((id) => id !== targetId);
            deletingGoat.value = null;
        },
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}

function confirmBulkDelete() {
    if (selectedIds.value.length === 0) return;
    deleteProcessing.value = true;

    router.delete('/ternak/bulk', {
        data: { ids: selectedIds.value },
        preserveScroll: true,
        onSuccess: () => {
            selectedIds.value = [];
            bulkDeleteModalOpen.value = false;
        },
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}

function handleCatalogKeydown(event) {
    if (event.key === 'Escape' && !deleteProcessing.value) {
        deletingGoat.value = null;
        bulkDeleteModalOpen.value = false;
        safeLockModalGoat.value = null;
    }
}

function openEditFromSafeLock() {
    if (!safeLockModalGoat.value) return;
    const target = safeLockModalGoat.value;
    safeLockModalGoat.value = null;
    openEditModal(target);
}

onMounted(() => {
    document.addEventListener('keydown', handleCatalogKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleCatalogKeydown);
});

function resetFilters() {
    searchQuery.value = '';
    selectedBreed.value = 'all';
    selectedStatusFilter.value = 'all';
    currentPage.value = 1;
}

function breedDotClass(breed) {
    switch (breed) {
        case 'Saanen':
            return 'bg-emerald-500';
        case 'Sapera':
            return 'bg-teal-400';
        case 'PE':
            return 'bg-amberGold-500';
        default:
            return 'bg-sky-400';
    }
}

function statusDotClass(status) {
    switch (status) {
        case 'Perah Aktif':
            return 'bg-emerald-500';
        case 'Bunting':
            return 'bg-sky-400';
        case 'Karantina':
            return 'bg-amber-500';
        case 'Mati':
            return 'bg-red-500';
        case 'Terjual':
            return 'bg-slate-400';
        default:
            return 'bg-teal-400';
    }
}

function statusTextClass(status) {
    switch (status) {
        case 'Perah Aktif':
            return 'text-emerald-600 dark:text-emerald-400';
        case 'Karantina':
            return 'text-amber-600 dark:text-amber-400';
        case 'Mati':
            return 'text-red-600 dark:text-red-400';
        case 'Terjual':
            return 'text-slate-500 dark:text-slate-400';
        default:
            return 'text-slate-700 dark:text-slate-300';
    }
}
</script>

<template>
    <Head :title="t('nav.ternak')" />

    <AppLayout :page-title="t('nav.ternak')">
        <!-- [CTRL+F ANCHOR] BENTO-TERNAK-ROOT -->
        <div class="w-full space-y-5">
            <!-- Header Bento Module -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5 md:flex-row md:items-center md:p-6">
                <!-- [CTRL+F ANCHOR] HEADER-KATALOG-DATA-TERNAK -->
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full bg-emerald-500" />
                        <span>{{ $t('ternak.catalogBadge') }}</span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                        {{ $t('ternak.catalogTitle') }}
                    </h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ $t('ternak.catalogSubtitle') }}
                    </p>
                </div>

                <!-- [CTRL+F ANCHOR] MOBILE-FULLWIDTH-TERNAK-CTA -->
                <div class="flex w-full flex-wrap items-center gap-2.5 sm:w-auto">
                    <Link
                        v-if="isManager"
                        href="/ternak/create"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-forest-500 dark:bg-emerald-600 dark:hover:bg-emerald-500 sm:w-auto sm:text-sm"
                    >
                        <ClipboardPlus class="h-4 w-4 shrink-0" />
                        <span>{{ $t('ternak.addEventBtn') }}</span>
                    </Link>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-TERNAK-STATS-ROW & RESPONSIVE-TERNAK-KPI-GRID -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('ternak.kpiActive') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.active }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.headUnit') }}</span>
                    </p>
                    <p class="mt-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ $t('ternak.kpiArchiveTotal', { total: stats.total }) }}
                        <span v-if="stats.total > stats.active" class="text-slate-400">
                            {{ $t('ternak.kpiInactiveCount', { count: stats.total - stats.active }) }}
                        </span>
                    </p>
                </article>

                <article
                    class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]"
                    :title="SAFE_LOCK_MESSAGE"
                >
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('ternak.kpiSuperior') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.superior }}
                        <span class="text-sm font-medium text-amber-500">⭐</span>
                    </p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-amberGold-500" />
                        <span>{{ $t('ternak.kpiSuperiorSub') }}</span>
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('ternak.kpiDairyActive') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.dairyActive }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.headUnit') }}</span>
                    </p>
                    <p class="mt-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                        {{ $t('ternak.kpiDairySub') }}
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('ternak.kpiQuarantine') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.quarantine }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.headUnit') }}</span>
                    </p>
                    <p class="mt-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                        {{ $t('ternak.kpiQuarantineSub') }}
                    </p>
                </article>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-TERNAK-FILTER-BAR -->
            <section class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5">
                <div class="flex flex-col gap-4">
                    <!-- Search Input + Status Select -->
                    <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                        <div class="relative md:col-span-7">
                            <Search class="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <!-- [CTRL+F ANCHOR] DARK-MODE-INPUT-CATALOG-SEARCH -->
                            <input
                                v-model="searchQuery"
                                type="search"
                                :placeholder="$t('ternak.searchPlaceholder')"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 ps-10 pe-9 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 dark:focus:bg-[#111827]"
                            />
                            <button
                                v-if="searchQuery"
                                type="button"
                                class="absolute end-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-200"
                                @click="searchQuery = ''"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="relative md:col-span-5">
                            <Filter class="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                            <!-- [CTRL+F ANCHOR] DARK-MODE-SELECT-CATALOG-STATUS -->
                            <select
                                v-model="selectedStatusFilter"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-slate-50 ps-10 pe-4 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:focus:bg-[#111827] dark:[color-scheme:dark]"
                            >
                                <option
                                    v-for="opt in statusOptions"
                                    :key="opt.key"
                                    :value="opt.key"
                                    class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                >
                                    {{ opt.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- [CTRL+F ANCHOR] RESPONSIVE-BREED-FILTER-TABS -->
                    <div class="flex flex-col gap-3 border-t border-slate-100 pt-3.5 dark:border-slate-800/80 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap sm:items-center sm:gap-1.5">
                            <button
                                v-for="tab in breedTabs"
                                :key="tab.key"
                                type="button"
                                :class="[
                                    'inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition-colors sm:min-h-[38px] sm:w-auto',
                                    selectedBreed === tab.key
                                        ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:text-white',
                                ]"
                                @click="selectedBreed = tab.key"
                            >
                                <span
                                    v-if="tab.key !== 'all'"
                                    :class="['h-1.5 w-1.5 rounded-full', breedDotClass(tab.key)]"
                                />
                                <span>{{ tab.label }}</span>
                                <span class="opacity-70">({{ tab.count }})</span>
                            </button>

                            <button
                                type="button"
                                :class="[
                                    'col-span-2 inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-lg px-3 text-xs font-semibold transition-colors sm:col-span-1 sm:min-h-[38px] sm:w-auto',
                                    selectedStatusFilter === 'superior'
                                        ? 'border border-amberGold-500/60 bg-amberGold-500/15 text-amber-700 dark:text-amber-300'
                                        : 'border border-slate-200 bg-white text-slate-600 hover:border-amberGold-500/50 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-400 dark:hover:text-amber-300',
                                ]"
                                @click="selectedStatusFilter = selectedStatusFilter === 'superior' ? 'all' : 'superior'"
                            >
                                <Star class="h-3.5 w-3.5 fill-amberGold-500 text-amberGold-500" />
                                <span>{{ $t('ternak.goldStarChip', { count: stats.superior }) }}</span>
                            </button>
                        </div>

                        <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400">
                            <span>{{ $t('ternak.showingCount', { count: filteredGoats.length }) }}</span>
                            <button
                                v-if="searchQuery || selectedBreed !== 'all' || selectedStatusFilter !== 'all'"
                                type="button"
                                class="font-semibold text-emerald-600 hover:underline dark:text-emerald-400"
                                @click="resetFilters"
                            >
                                {{ $t('common.reset') }}
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BULK-SELECT-ACTION-BAR (Muncul saat >= 1 ternak dicentang) -->
            <section
                v-if="selectedIds.length > 0"
                class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-red-300 bg-red-50 px-4 py-3 dark:border-red-500/40 dark:bg-red-950/25"
                role="region"
                aria-label="Bulk Selection Actions"
            >
                <div class="flex flex-wrap items-center gap-3">
                    <span class="inline-flex items-center gap-2 text-sm font-bold text-red-900 dark:text-red-200">
                        <span class="h-2 w-2 rounded-full bg-red-500" />
                        <span>{{ $t('ternak.selectedCount', { count: selectedIds.length }) }}</span>
                    </span>
                    <button
                        type="button"
                        class="text-xs font-semibold text-slate-600 underline hover:text-slate-900 dark:text-slate-400 dark:hover:text-white"
                        @click="clearSelection"
                    >
                        {{ $t('ternak.clearSelection') }}
                    </button>
                </div>

                <button
                    type="button"
                    class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 text-xs font-bold text-white transition-colors hover:bg-red-700 sm:w-auto sm:text-sm"
                    @click="bulkDeleteModalOpen = true"
                >
                    <Trash2 class="h-4 w-4" />
                    <span>{{ $t('ternak.bulkDeleteBtn') }}</span>
                </button>
            </section>

            <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-TERNAK-TABLE (Single-layer Bento table + Overflow Guard) -->
            <section class="rounded-2xl bg-white dark:bg-[#111827]">
                <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-[820px] w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800/80 dark:text-slate-400">
                                <th class="w-12 ps-5 pe-2 py-3.5 text-start">
                                    <input
                                        type="checkbox"
                                        :checked="isAllPageSelected"
                                        :indeterminate.prop="isSomePageSelected"
                                        :aria-label="$t('common.all')"
                                        class="h-4 w-4 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-900"
                                        @change="toggleSelectAllPage"
                                    />
                                </th>
                                <th class="px-4 py-3.5 text-start">{{ $t('ternak.colLivestock') }}</th>
                                <th class="px-4 py-3.5 text-start">{{ $t('ternak.colBreed') }}</th>
                                <th class="px-4 py-3.5 text-start">{{ $t('ternak.colGender') }}</th>
                                <th class="px-4 py-3.5 text-start">{{ $t('ternak.colBirthAge') }}</th>
                                <th class="px-4 py-3.5 text-start">{{ $t('ternak.colHealthStatus') }}</th>
                                <th class="px-5 py-3.5 text-end">{{ $t('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <tr v-if="paginatedGoats.length === 0">
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ $t('ternak.emptyTable') }}
                                </td>
                            </tr>
                            <tr
                                v-for="goat in paginatedGoats"
                                :key="goat.id"
                                :class="[
                                    'transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40',
                                    selectedIds.includes(goat.id) ? 'bg-red-50/40 dark:bg-red-950/15' : '',
                                ]"
                            >
                                <td class="w-12 ps-5 pe-2 py-3.5">
                                    <input
                                        type="checkbox"
                                        :checked="selectedIds.includes(goat.id)"
                                        :aria-label="`Pilih ${goat.tag_number} - ${goat.name}`"
                                        class="h-4 w-4 cursor-pointer rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 dark:border-slate-600 dark:bg-slate-900"
                                        @change="toggleSelectGoat(goat.id)"
                                    />
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex items-center gap-3">
                                        <GoatBreedIcon :breed="goat.breed" size="md" />
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2">
                                                <span class="font-mono text-xs font-bold text-slate-500 dark:text-slate-400">
                                                    {{ goat.tag_number }}
                                                </span>
                                                <button
                                                    v-if="goat.is_superior_breeding"
                                                    type="button"
                                                    class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[11px] font-bold text-amber-600 transition hover:bg-amber-500/15 dark:text-amber-400"
                                                    :title="SAFE_LOCK_MESSAGE"
                                                    @click="safeLockModalGoat = goat"
                                                >
                                                    <Star class="h-3.5 w-3.5 fill-amberGold-500 text-amberGold-500" />
                                                    <span>Parent Stock</span>
                                                </button>
                                            </div>
                                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                                {{ goat.name }}
                                            </p>
                                        </div>
                                    </div>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                        <span :class="['h-2 w-2 rounded-full', breedDotClass(goat.breed)]" />
                                        {{ goat.breed }}
                                    </span>
                                </td>

                                <td class="px-4 py-3.5 text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ goat.gender }}
                                </td>

                                <td class="px-4 py-3.5">
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                        {{ goat.display_birth_date }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                        {{ goat.age_label }}
                                    </p>
                                </td>

                                <td class="px-4 py-3.5">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 text-xs font-semibold',
                                            statusTextClass(goat.status),
                                        ]"
                                    >
                                        <span :class="['h-1.5 w-1.5 rounded-full', statusDotClass(goat.status)]" />
                                        {{ displayStatusLabel(goat.status) }}
                                    </span>
                                </td>

                                <!-- [CTRL+F ANCHOR] ROW-ACTIONS-EDIT-DETAIL-DELETE -->
                                <td class="px-5 py-3.5 text-end">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition-colors hover:border-amber-500/50 hover:text-amber-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-amber-500/50 dark:hover:text-amber-400"
                                            :title="$t('ternak.editStatusProfile')"
                                            :aria-label="$t('ternak.editStatusProfile')"
                                            @click="openEditModal(goat)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                        </button>
                                        <Link
                                            :href="`/ternak/${goat.id}`"
                                            class="inline-flex h-9 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition-colors hover:border-emerald-500/50 hover:text-forest-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-emerald-500/50 dark:hover:text-emerald-400"
                                        >
                                            <span>{{ $t('ternak.viewFullProfile') }}</span>
                                            <ArrowUpRight class="h-3.5 w-3.5" />
                                        </Link>
                                        <button
                                            type="button"
                                            class="inline-flex h-9 items-center justify-center gap-1 rounded-lg border border-red-300 bg-red-50 px-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/40 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-900/60"
                                            :title="$t('common.delete')"
                                            :aria-label="`${$t('common.delete')} ${goat.tag_number}`"
                                            @click="openSingleDeleteModal(goat)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                            <span class="hidden sm:inline">{{ $t('common.delete') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Lightweight Pagination Footer -->
                <div
                    v-if="filteredGoats.length > 0"
                    class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 px-5 py-3.5 text-xs text-slate-500 dark:border-slate-800/80 dark:text-slate-400"
                >
                    <div class="flex items-center gap-2">
                        <span>{{ $t('common.rowsPerPage') }}</span>
                        <select
                            v-model.number="perPage"
                            class="h-8 rounded-lg border border-slate-200 bg-slate-50 px-2 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-200 dark:[color-scheme:dark]"
                        >
                            <option :value="25" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">25</option>
                            <option :value="50" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">50</option>
                            <option :value="200" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('common.all') }} ({{ filteredGoats.length }})</option>
                        </select>
                    </div>

                    <div v-if="totalPages > 1" class="flex items-center gap-2">
                        <button
                            type="button"
                            :disabled="currentPage <= 1"
                            class="h-8 rounded-lg border border-slate-200 px-3 font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-40 dark:border-slate-800 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="currentPage--"
                        >
                            {{ $t('common.previous') }}
                        </button>
                        <span class="font-semibold text-slate-700 dark:text-slate-200">
                            {{ currentPage }} / {{ totalPages }}
                        </span>
                        <button
                            type="button"
                            :disabled="currentPage >= totalPages"
                            class="h-8 rounded-lg border border-slate-200 px-3 font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-40 dark:border-slate-800 dark:text-slate-200 dark:hover:bg-slate-800"
                            @click="currentPage++"
                        >
                            {{ $t('common.next') }}
                        </button>
                    </div>
                </div>
            </section>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-EDIT-STATUS-CATALOG -->
        <EditGoatModal
            :open="Boolean(editingGoat)"
            :goat="editingGoat"
            @close="closeEditModal"
        />

        <!-- [CTRL+F ANCHOR] MODAL-DELETE-SINGLE-TERNAK -->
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
                    v-if="deletingGoat"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="single-delete-title"
                    @click.self="closeSingleDeleteModal"
                >
                    <div class="w-full max-w-md rounded-xl border border-red-500/40 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-500/30 bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-600 uppercase dark:text-red-400">
                                        {{ $t('ternak.singleDeleteTitle') }}
                                    </p>
                                    <h3 id="single-delete-title" class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('ternak.singleDeleteHeading') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="closeSingleDeleteModal"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/30 dark:text-red-200">
                            {{ $t('ternak.singleDeleteBody', { tag: deletingGoat.tag_number, name: deletingGoat.name }) }}
                        </p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="closeSingleDeleteModal"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-60"
                                @click="confirmSingleDelete"
                            >
                                <Trash2 class="h-4 w-4" />
                                <span>{{ deleteProcessing ? $t('common.deleting') : $t('common.yesDelete') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- [CTRL+F ANCHOR] MODAL-BULK-DELETE-TERNAK -->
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
                    v-if="bulkDeleteModalOpen"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="bulk-delete-title"
                    @click.self="!deleteProcessing && (bulkDeleteModalOpen = false)"
                >
                    <div class="w-full max-w-md rounded-xl border border-red-500/40 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-500/30 bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-600 uppercase dark:text-red-400">
                                        {{ $t('ternak.bulkDeleteTitle') }}
                                    </p>
                                    <h3 id="bulk-delete-title" class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('ternak.bulkDeleteHeading', { count: selectedIds.length }) }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="bulkDeleteModalOpen = false"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/30 dark:text-red-200">
                            {{ $t('ternak.bulkDeleteBody', { count: selectedIds.length }) }}
                        </p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="bulkDeleteModalOpen = false"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-60"
                                @click="confirmBulkDelete"
                            >
                                <Trash2 class="h-4 w-4" />
                                <span>{{ deleteProcessing ? $t('common.deleting') : $t('ternak.bulkDeleteSubmit', { count: selectedIds.length }) }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
        <!-- [CTRL+F ANCHOR] MODAL-SAFE-LOCK-CATALOG -->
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
                    v-if="safeLockModalGoat"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="catalog-safe-lock-title"
                    @click.self="safeLockModalGoat = null"
                >
                    <div class="w-full max-w-lg rounded-xl border border-amber-500/50 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/40 bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400">
                                    <ShieldAlert class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-amber-600 uppercase dark:text-amber-400">
                                        {{ $t('ternak.safeLockBadge') }}
                                    </p>
                                    <h3 id="catalog-safe-lock-title" class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('ternak.safeLockModalTitle') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white"
                                :aria-label="$t('common.close')"
                                @click="safeLockModalGoat = null"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <div class="mt-4 flex items-start gap-2.5 rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-sm font-bold leading-relaxed text-amber-900 dark:border-amber-500/40 dark:bg-amber-950/30 dark:text-amber-200">
                            <Lock class="mt-0.5 h-4 w-4 shrink-0" />
                            <span>{{ SAFE_LOCK_MESSAGE }}</span>
                        </div>

                        <div class="mt-4 flex items-center justify-between border-y border-slate-200 py-3 text-xs dark:border-slate-800">
                            <div>
                                <p class="font-bold text-slate-900 dark:text-white">
                                    {{ safeLockModalGoat.tag_number }} &bull; {{ safeLockModalGoat.name }}
                                </p>
                                <p class="text-slate-500 dark:text-slate-400">
                                    {{ $t('ternak.detailBreedPrefix') }} {{ safeLockModalGoat.breed }} &bull; {{ displayStatusLabel(safeLockModalGoat.status) }}
                                </p>
                            </div>
                            <span class="inline-flex items-center gap-1 font-bold text-amber-600 dark:text-amber-400">
                                <Star class="h-4 w-4 fill-amberGold-500 text-amberGold-500" />
                                <span>{{ $t('ternak.goldStarLabel') }}</span>
                            </span>
                        </div>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="safeLockModalGoat = null"
                            >
                                {{ $t('common.close') }}
                            </button>
                            <button
                                type="button"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700"
                                @click="openEditFromSafeLock"
                            >
                                <Pencil class="h-3.5 w-3.5" />
                                <span>{{ $t('ternak.safeLockEditOwner') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
