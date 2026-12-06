<!--
  [PAGE-DESCRIPTION] Halaman 5 (/ternak/{id}): Detail Profil Individu Ternak dalam format Bento Grid Modular Minimalist — Header Profil Siluet Ras & Bintang Emas, Modul Silsilah Genetik (Sire & Dam + Keturunan), Modul Riwayat Kesehatan & Vaksinasi, Modul Histori Produksi Susu (khusus betina produktif), dan Log Peristiwa Individu.
  [CTRL+F ANCHOR] PAGE-TERNAK-DETAIL-SHOW
  [IMAGE-PLACEHOLDER] Menggunakan GoatBreedIcon (siluet ras ringan SVG) dan badge Bintang Emas pada header profil kambing.
-->

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import EditGoatModal from '@/Components/EditGoatModal.vue';
import GoatBreedIcon from '@/Components/GoatBreedIcon.vue';
import {
    AlertTriangle,
    ArrowLeft,
    ArrowUpRight,
    ClipboardPlus,
    GitBranch,
    HeartPulse,
    History,
    MapPin,
    Milk,
    Pencil,
    Scale,
    ShieldAlert,
    Star,
    Trash2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    goat: {
        type: Object,
        required: true,
    },
    pedigree: {
        type: Object,
        required: true,
    },
    medicalHistory: {
        type: Array,
        default: () => [],
    },
    mutationHistory: {
        type: Array,
        default: () => [],
    },
    milkHistory: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const page = usePage();

const editModalOpen = ref(false);
const deleteModalOpen = ref(false);
const deleting = ref(false);
const isManager = computed(() => page.props.auth?.user?.role === 'manager_kandang');

function displayStatusLabel(status) {
    if (status === 'Cempe Lepas Susu') return t('ternak.statusKid');
    if (status === 'Perah Aktif') return t('ternak.statusDairy');
    if (status === 'Bunting') return t('ternak.statusPregnant');
    if (status === 'Karantina') return t('ternak.statusQuarantine');
    if (status === 'Pejantan') return t('ternak.statusBuck');
    return status;
}

function confirmDeleteGoat() {
    deleting.value = true;
    router.delete(`/ternak/${props.goat.id}`, {
        onFinish: () => {
            deleting.value = false;
            deleteModalOpen.value = false;
        },
    });
}

function handleDetailKeydown(event) {
    if (event.key === 'Escape' && deleteModalOpen.value && !deleting.value) {
        deleteModalOpen.value = false;
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleDetailKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleDetailKeydown);
});

const avgIndividualMilk = computed(() => {
    if (!props.milkHistory.length) return 0;
    const sum = props.milkHistory.reduce((acc, row) => acc + Number(row.total || 0), 0);
    return (sum / props.milkHistory.length).toFixed(2);
});

const maxIndividualMilk = computed(() => {
    if (!props.milkHistory.length) return 1;
    return Math.max(0.5, ...props.milkHistory.map((row) => Number(row.total || 0)));
});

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
        default:
            return 'bg-slate-400';
    }
}

function formatRupiah(value) {
    if (value === null || value === undefined) return null;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(value);
}
</script>

<template>
    <Head :title="`${goat.tag_number} — ${goat.name}`" />

    <AppLayout :page-title="`${goat.tag_number} • ${goat.name}`">
        <!-- [CTRL+F ANCHOR] BENTO-GOAT-DETAIL-ROOT -->
        <div class="w-full space-y-5">
            <!-- [CTRL+F ANCHOR] BENTO-GOAT-PROFILE-HEADER -->
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] sm:p-6">
                <div class="flex flex-col justify-between gap-5 md:flex-row md:items-center">
                    <div class="flex items-start gap-4">
                        <GoatBreedIcon :breed="goat.breed" size="lg" />

                        <div class="min-w-0 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono text-xs font-bold text-slate-500 dark:text-slate-400">
                                    {{ goat.tag_number }}
                                </span>
                                <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-700 dark:text-slate-200">
                                    <span :class="['h-2 w-2 rounded-full', statusDotClass(goat.status)]" />
                                    {{ displayStatusLabel(goat.status) }}
                                </span>
                                <span
                                    v-if="goat.is_superior_breeding"
                                    class="inline-flex items-center gap-1 text-xs font-bold text-amber-600 dark:text-amber-400"
                                >
                                    <Star class="h-3.5 w-3.5 fill-amberGold-500 text-amberGold-500" />
                                    <span>{{ $t('ternak.detailSuperiorBadge') }}</span>
                                </span>
                            </div>

                            <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                                {{ goat.name }}
                            </h2>

                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                                {{ $t('ternak.detailBreedPrefix') }} <strong class="text-slate-800 dark:text-slate-200">{{ goat.breed }}</strong>
                                &bull; {{ goat.gender }}
                                &bull; {{ $t('ternak.detailBorn') }} {{ goat.display_birth_date }} ({{ goat.age_label }})
                            </p>

                            <!-- Optional Body Weight & Barn Location Strip -->
                            <div
                                v-if="goat.body_weight || goat.barn_location"
                                class="flex flex-wrap items-center gap-4 pt-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                            >
                                <span v-if="goat.body_weight" class="inline-flex items-center gap-1.5">
                                    <Scale class="h-3.5 w-3.5 text-emerald-500" />
                                    <span>{{ $t('ternak.detailWeight') }} <strong class="text-slate-800 dark:text-slate-200">{{ Number(goat.body_weight).toFixed(1) }} kg</strong></span>
                                </span>
                                <span v-if="goat.barn_location" class="inline-flex items-center gap-1.5">
                                    <MapPin class="h-3.5 w-3.5 text-emerald-500" />
                                    <span>{{ $t('ternak.detailLocation') }} <strong class="text-slate-800 dark:text-slate-200">{{ goat.barn_location }}</strong></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- [CTRL+F ANCHOR] ACTION-BUTTONS-EDIT-AND-DELETE-TERNAK (Mobile Full-Width >= 44px) -->
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap md:shrink-0">
                        <Link
                            href="/ternak"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-sm font-medium text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-600 sm:w-auto"
                        >
                            <ArrowLeft class="h-4 w-4" />
                            <span>{{ $t('common.backToCatalog') }}</span>
                        </Link>
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-emerald-700 sm:w-auto"
                            @click="editModalOpen = true"
                        >
                            <Pencil class="h-4 w-4" />
                            <span>{{ $t('ternak.editStatusProfile') }}</span>
                        </button>
                        <button
                            type="button"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-1.5 rounded-lg border border-red-300 bg-red-50 px-3 py-2 text-sm font-medium text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/40 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-900/60 sm:w-auto"
                            @click="deleteModalOpen = true"
                        >
                            <Trash2 class="h-4 w-4" />
                            <span>{{ $t('common.delete') }}</span>
                        </button>
                    </div>
                </div>

                <!-- Sale Blocker Protection Notice for Superior Breeders -->
                <div
                    v-if="goat.is_superior_breeding"
                    class="mt-5 flex items-center gap-2.5 border-t border-slate-100 pt-4 text-xs font-medium text-amber-700 dark:border-slate-800/80 dark:text-amber-400"
                >
                    <ShieldAlert class="h-4 w-4 shrink-0" />
                    <span>{{ $t('ternak.safeLockMessage') }}</span>
                </div>
            </section>

            <!-- Bento Row 2: Genetic Pedigree + Medical & Vaccination History -->
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                <!-- [CTRL+F ANCHOR] BENTO-GENETIC-PEDIGREE -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <GitBranch class="h-4 w-4 text-emerald-500" />
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $t('ternak.detailPedigreeTitle') }}
                            </h3>
                        </div>
                        <span class="text-[11px] font-medium text-slate-400">Sire &amp; Dam</span>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <!-- Pejantan (Sire) -->
                        <div class="flex items-center justify-between gap-3 py-3 first:pt-0">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                    {{ $t('ternak.detailSire') }}
                                </p>
                                <template v-if="pedigree.sire">
                                    <p class="mt-0.5 truncate text-sm font-bold text-slate-900 dark:text-white">
                                        {{ pedigree.sire.tag_number }} &bull; {{ pedigree.sire.name }}
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $t('ternak.detailBreedPrefix') }} {{ pedigree.sire.breed }} &bull; {{ displayStatusLabel(pedigree.sire.status) }}
                                    </p>
                                </template>
                                <p v-else class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('ternak.detailUnknownSire') }}
                                </p>
                            </div>
                            <Link
                                v-if="pedigree.sire"
                                :href="`/ternak/${pedigree.sire.id}`"
                                class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-slate-200 px-2.5 text-xs font-semibold text-slate-700 hover:text-emerald-500 dark:border-slate-700 dark:text-slate-300"
                            >
                                <span>{{ $t('ternak.detailProfileLink') }}</span>
                                <ArrowUpRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <!-- Indukan (Dam) -->
                        <div class="flex items-center justify-between gap-3 py-3">
                            <div class="min-w-0">
                                <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                    {{ $t('ternak.detailDam') }}
                                </p>
                                <template v-if="pedigree.dam">
                                    <p class="mt-0.5 flex items-center gap-1.5 truncate text-sm font-bold text-slate-900 dark:text-white">
                                        <span>{{ pedigree.dam.tag_number }} &bull; {{ pedigree.dam.name }}</span>
                                        <Star
                                            v-if="pedigree.dam.is_superior_breeding"
                                            class="h-3.5 w-3.5 shrink-0 fill-amberGold-500 text-amberGold-500"
                                        />
                                    </p>
                                    <p class="text-xs text-slate-500 dark:text-slate-400">
                                        {{ $t('ternak.detailBreedPrefix') }} {{ pedigree.dam.breed }} &bull; {{ displayStatusLabel(pedigree.dam.status) }}
                                    </p>
                                </template>
                                <p v-else class="mt-0.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('ternak.detailUnknownDam') }}
                                </p>
                            </div>
                            <Link
                                v-if="pedigree.dam"
                                :href="`/ternak/${pedigree.dam.id}`"
                                class="inline-flex h-8 shrink-0 items-center gap-1 rounded-lg border border-slate-200 px-2.5 text-xs font-semibold text-slate-700 hover:text-emerald-500 dark:border-slate-700 dark:text-slate-300"
                            >
                                <span>{{ $t('ternak.detailProfileLink') }}</span>
                                <ArrowUpRight class="h-3.5 w-3.5" />
                            </Link>
                        </div>

                        <!-- Offspring (Keturunan) -->
                        <div class="pt-3">
                            <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                                {{ $t('ternak.detailOffspringTitle', { count: pedigree.offspring.length }) }}
                            </p>
                            <p
                                v-if="pedigree.offspring.length === 0"
                                class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400"
                            >
                                {{ $t('ternak.detailNoOffspring') }}
                            </p>
                            <div v-else class="mt-2 flex flex-wrap gap-2">
                                <Link
                                    v-for="child in pedigree.offspring"
                                    :key="child.id"
                                    :href="`/ternak/${child.id}`"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-emerald-500/50 hover:text-emerald-500 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200"
                                >
                                    <span class="font-mono text-[11px] text-slate-400">{{ child.tag_number }}</span>
                                    <span>{{ child.name }}</span>
                                    <ArrowUpRight class="h-3 w-3 opacity-70" />
                                </Link>
                            </div>
                        </div>
                    </div>
                </article>

                <!-- [CTRL+F ANCHOR] BENTO-MEDICAL-HISTORY -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <HeartPulse class="h-4 w-4 text-amber-500" />
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $t('ternak.detailMedicalTitle') }}
                            </h3>
                        </div>
                        <Link
                            href="/kesehatan"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-forest-700 hover:underline dark:text-emerald-400"
                        >
                            <span>{{ $t('ternak.detailMedicalLink') }}</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div
                        v-if="medicalHistory.length === 0"
                        class="py-6 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ $t('ternak.detailNoMedical') }}
                    </div>
                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <li
                            v-for="med in medicalHistory"
                            :key="med.id"
                            class="py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span
                                        :class="[
                                            'h-2 w-2 rounded-full',
                                            med.healing_status === 'dalam_perawatan' ? 'bg-amber-500' : 'bg-emerald-500',
                                        ]"
                                    />
                                    <span class="text-xs font-bold text-slate-900 uppercase dark:text-white">
                                        {{ med.diagnosis_category }}
                                    </span>
                                    <span class="text-[11px] font-medium text-slate-400">
                                        &bull; {{ med.record_date }}
                                    </span>
                                </div>
                                <span
                                    :class="[
                                        'text-[11px] font-semibold',
                                        med.healing_status === 'dalam_perawatan'
                                            ? 'text-amber-600 dark:text-amber-400'
                                            : 'text-emerald-600 dark:text-emerald-400',
                                    ]"
                                >
                                    {{ med.healing_status === 'dalam_perawatan' ? $t('ternak.detailInCare') : $t('ternak.detailHealed') }}
                                </span>
                            </div>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                                {{ med.clinical_symptoms }}
                            </p>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                {{ $t('ternak.detailTreatmentLabel') }} {{ med.treatment_notes }}
                                <span v-if="med.medicine_dosage"> &bull; {{ $t('ternak.detailDosageLabel') }} {{ med.medicine_dosage }}</span>
                            </p>
                        </li>
                    </ul>
                </article>
            </section>

            <!-- Bento Row 3: Individual Milk History (Productive Female) + Mutation Log -->
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] BENTO-INDIVIDUAL-MILK-HISTORY -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Milk class="h-4 w-4 text-emerald-500" />
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $t('ternak.detailMilkTitle') }}
                                </h3>
                                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('ternak.detailMilkSubtitle') }}
                                </p>
                            </div>
                        </div>

                        <div v-if="goat.is_productive_female && milkHistory.length" class="text-end">
                            <p class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ avgIndividualMilk }} <span class="text-xs font-medium text-slate-400">{{ $t('susu.perDayUnit') }}</span>
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="!goat.is_productive_female"
                        class="py-6 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ $t('ternak.detailMilkNotApplicable', { gender: goat.gender, status: displayStatusLabel(goat.status) }) }}
                    </div>

                    <div v-else class="space-y-3">
                        <div
                            v-for="row in milkHistory"
                            :key="row.id"
                            class="space-y-1"
                        >
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-slate-700 dark:text-slate-200">{{ row.display_date }}</span>
                                <span class="text-slate-500 dark:text-slate-400">
                                    {{ $t('common.morning') }} {{ row.morning.toFixed(2) }} L &bull; {{ $t('common.afternoon') }} {{ row.afternoon.toFixed(2) }} L &bull;
                                    <strong class="text-slate-900 dark:text-white">{{ row.total.toFixed(2) }} L</strong>
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    class="h-full rounded-full bg-emerald-500"
                                    :style="{ width: Math.min(100, Math.round((row.total / maxIndividualMilk) * 100)) + '%' }"
                                />
                            </div>
                        </div>
                    </div>
                </article>

                <!-- [CTRL+F ANCHOR] BENTO-MUTATION-LOG -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-5">
                    <div class="mb-4 flex items-center gap-2">
                        <History class="h-4 w-4 text-slate-400" />
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ $t('ternak.detailEventLogTitle') }}
                        </h3>
                    </div>

                    <div
                        v-if="mutationHistory.length === 0"
                        class="py-6 text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ $t('ternak.detailNoEventLog') }}
                    </div>
                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <li
                            v-for="ev in mutationHistory"
                            :key="ev.id"
                            class="py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-emerald-600 uppercase dark:text-emerald-400">
                                    {{ ev.event_type }}
                                </span>
                                <span class="text-[11px] font-medium text-slate-400">
                                    {{ ev.event_date }}
                                </span>
                            </div>
                            <p v-if="ev.price !== null" class="mt-0.5 text-xs font-bold text-slate-900 dark:text-white">
                                {{ formatRupiah(ev.price) }}
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                {{ ev.notes || '-' }}
                            </p>
                        </li>
                    </ul>
                </article>
            </section>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-EDIT-STATUS-DETAIL -->
        <EditGoatModal
            :open="editModalOpen"
            :goat="goat"
            @close="editModalOpen = false"
        />

        <!-- [CTRL+F ANCHOR] MODAL-DELETE-TERNAK-CONFIRM -->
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
                    v-if="deleteModalOpen"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="delete-goat-modal-title"
                    @click.self="!deleting && (deleteModalOpen = false)"
                >
                    <div class="w-full max-w-md rounded-xl border border-red-500/40 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-500/30 bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-600 uppercase dark:text-red-400">
                                        {{ $t('ternak.detailDeleteTitle') }}
                                    </p>
                                    <h3 id="delete-goat-modal-title" class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('ternak.detailDeleteHeading') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="deleting"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                                :aria-label="$t('common.close')"
                                @click="deleteModalOpen = false"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/30 dark:text-red-200">
                            {{ $t('ternak.detailDeleteBody', { tag: goat.tag_number, name: goat.name }) }}
                        </p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                :disabled="deleting"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="deleteModalOpen = false"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="button"
                                :disabled="deleting"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 text-xs font-bold text-white transition-colors hover:bg-red-700 disabled:opacity-60"
                                @click="confirmDeleteGoat"
                            >
                                <Trash2 class="h-4 w-4" />
                                <span>{{ deleting ? $t('common.deleting') : $t('common.yesDeletePermanent') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
