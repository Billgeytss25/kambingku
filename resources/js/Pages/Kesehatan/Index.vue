<!--
  [PAGE-DESCRIPTION] Halaman 7 (/kesehatan): Rekam Medis & Kesehatan Ternak berbasis Icon-Based UI (Triage Kembung/Darurat, Mastitis, Medis/Vitamin/Buduk tanpa beban upload file fisik), Sakelar Status Karantina otomatis, Tabel Riwayat Penanganan, serta Modal Edit (koreksi dosis/status Sembuh) dan Modal Hapus.
  [CTRL+F ANCHOR] PAGE-KESEHATAN-REKAM-MEDIS
  [IMAGE-PLACEHOLDER] Menggunakan ikon vektor SVG Lucide ringan (Icon-Based UI) untuk menjaga waktu muat halaman < 2 detik.
-->

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    AlertOctagon,
    AlertTriangle,
    CheckCircle2,
    Droplet,
    HeartPulse,
    Pencil,
    Save,
    Search,
    ShieldAlert,
    Stethoscope,
    Syringe,
    Trash2,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    goats: {
        type: Array,
        default: () => [],
    },
    records: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        required: true,
    },
    todayDate: {
        type: String,
        required: true,
    },
    defaultOfficer: {
        type: String,
        default: 'Dwi Sis Setya',
    },
});

const { t } = useI18n();

const TRIAGE_PRESETS = {
    kembung: {
        label: 'Kembung / Darurat',
        short: 'Kembung',
        hint: 'Gas rumput muda — suntik perut / selang uap / minyak nabati',
        symptoms: 'Perut sisi kiri membesar kencang berisi gas pasca konsumsi hijauan muda, napas cepat.',
        treatment: 'Penanganan darurat selang uap lambung, pemberian minyak nabati hangat, dan pemijatan rumen.',
        dosage: 'Bloat-X Oral 25 ml + Vitamin B-Kompleks 3 ml',
        quarantineDefault: true,
    },
    mastitis: {
        label: 'Mastitis / Ambing Susu',
        short: 'Mastitis',
        hint: 'Radang kantung susu — kompres air hangat & salep intramammary',
        symptoms: 'Ambing terasa hangat, bengkak kemerahan, hasil perahan menggumpal dan susu berkurang.',
        treatment: 'Kompres air hangat 3x sehari, pemerahan terpisah hingga tuntas, oles salep & antiseptik puting.',
        dosage: 'Intramammary Antibiotic Tube 1x/hari selama 3 hari',
        quarantineDefault: true,
    },
    lainnya: {
        label: 'Medis / Vitamin / Buduk',
        short: 'Medis / Vit',
        hint: 'Koreng bulu rontok (scabies/buduk), vaksinasi, vitamin, antibiotik',
        symptoms: 'Pemberian vitamin penunjang laktasi / perawatan koreng kulit (buduk) ringan.',
        treatment: 'Injeksi vitamin B-kompleks / salep anti-parasit kulit dan sanitasi bilah kandang.',
        dosage: 'Vitamin B-Kompleks 3 ml IM / Wormectin 1 ml SC',
        quarantineDefault: false,
    },
};

// [CTRL+F ANCHOR] STATE-FORM-REKAM-MEDIS
const goatSearch = ref('');
const historySearch = ref('');
const historyFilter = ref('all'); // all | kembung | mastitis | lainnya | dalam_perawatan | sembuh

const form = useForm({
    kambing_id: '',
    diagnosis_category: 'kembung',
    record_date: props.todayDate,
    clinical_symptoms: TRIAGE_PRESETS.kembung.symptoms,
    treatment_notes: TRIAGE_PRESETS.kembung.treatment,
    medicine_dosage: TRIAGE_PRESETS.kembung.dosage,
    medical_officer: props.defaultOfficer,
    is_quarantined: true,
});

const editingRecord = ref(null);
const deletingRecord = ref(null);
const deleteProcessing = ref(false);

const editForm = useForm({
    diagnosis_category: 'kembung',
    clinical_symptoms: '',
    treatment_notes: '',
    medicine_dosage: '',
    medical_officer: props.defaultOfficer,
    is_quarantined: false,
    healing_status: 'dalam_perawatan',
});

const filteredGoats = computed(() => {
    const q = goatSearch.value.trim().toLowerCase();
    if (!q) return props.goats;
    return props.goats.filter(
        (g) => g.tag_number.toLowerCase().includes(q) || g.name.toLowerCase().includes(q)
    );
});

const filteredRecords = computed(() => {
    const q = historySearch.value.trim().toLowerCase();
    return props.records.filter((rec) => {
        if (q) {
            const matchTag = rec.tag_number.toLowerCase().includes(q);
            const matchName = rec.goat_name.toLowerCase().includes(q);
            const matchDosage = (rec.medicine_dosage || '').toLowerCase().includes(q);
            if (!matchTag && !matchName && !matchDosage) return false;
        }
        if (historyFilter.value === 'dalam_perawatan' || historyFilter.value === 'sembuh') {
            return rec.healing_status === historyFilter.value;
        }
        if (['kembung', 'mastitis', 'lainnya'].includes(historyFilter.value)) {
            return rec.diagnosis_category === historyFilter.value;
        }
        return true;
    });
});

function selectTriage(category) {
    form.diagnosis_category = category;
    const preset = TRIAGE_PRESETS[category];
    if (preset) {
        form.clinical_symptoms = preset.symptoms;
        form.treatment_notes = preset.treatment;
        form.medicine_dosage = preset.dosage;
        form.is_quarantined = preset.quarantineDefault;
    }
}

function submitMedicalRecord() {
    form.post('/kesehatan', {
        preserveScroll: true,
        onSuccess: () => {
            form.kambing_id = '';
        },
    });
}

function openEditModal(record) {
    editingRecord.value = record;
    editForm.diagnosis_category = record.diagnosis_category;
    editForm.clinical_symptoms = record.clinical_symptoms;
    editForm.treatment_notes = record.treatment_notes;
    editForm.medicine_dosage = record.medicine_dosage || '';
    editForm.medical_officer = record.medical_officer || props.defaultOfficer;
    editForm.is_quarantined = Boolean(record.is_quarantined);
    editForm.healing_status = record.healing_status;
    editForm.clearErrors();
}

function closeEditModal() {
    if (editForm.processing) return;
    editingRecord.value = null;
}

function submitEditRecord() {
    if (!editingRecord.value) return;
    editForm.patch(`/kesehatan/${editingRecord.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingRecord.value = null;
        },
    });
}

function openDeleteModal(record) {
    deletingRecord.value = record;
}

function closeDeleteModal() {
    if (deleteProcessing.value) return;
    deletingRecord.value = null;
}

function confirmDeleteRecord() {
    if (!deletingRecord.value) return;
    deleteProcessing.value = true;
    router.delete(`/kesehatan/${deletingRecord.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deletingRecord.value = null;
        },
        onFinish: () => {
            deleteProcessing.value = false;
        },
    });
}

function triageDotClass(category) {
    if (category === 'kembung') return 'bg-red-500';
    if (category === 'mastitis') return 'bg-amber-500';
    return 'bg-sky-400';
}

function triageTextClass(category) {
    if (category === 'kembung') return 'text-red-600 dark:text-red-400';
    if (category === 'mastitis') return 'text-amber-600 dark:text-amber-400';
    return 'text-sky-600 dark:text-sky-400';
}

// [CTRL+F ANCHOR] I18N-KESEHATAN-TRIAGE-LABEL
function triageLabel(category) {
    if (category === 'kembung') return t('kesehatan.triageBloatShort');
    if (category === 'mastitis') return t('kesehatan.triageMastitisShort');
    return t('kesehatan.triageOtherShort');
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        closeEditModal();
        closeDeleteModal();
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
    <Head :title="t('nav.kesehatan')" />

    <AppLayout :page-title="t('nav.kesehatan')">
        <!-- [CTRL+F ANCHOR] BENTO-KESEHATAN-ROOT -->
        <div class="w-full space-y-5">
            <!-- [CTRL+F ANCHOR] I18N-KESEHATAN-HEADER -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5 md:flex-row md:items-center md:p-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full bg-amber-500" />
                        <span>{{ $t('kesehatan.headerBadge') }}</span>
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $t('kesehatan.headerTitle') }}
                    </h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ $t('kesehatan.headerSubtitle') }}
                    </p>
                </div>

                <div class="flex items-center gap-2 text-xs font-semibold text-slate-500 dark:text-slate-400">
                    <Stethoscope class="h-4 w-4 text-emerald-500" />
                    <span>{{ $t('kesehatan.defaultOfficer') }} <strong class="text-slate-900 dark:text-white">{{ defaultOfficer }}</strong></span>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-KESEHATAN-STATS & RESPONSIVE-KESEHATAN-KPI-GRID -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('kesehatan.kpiActiveCases') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.activeCases }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.casesUnit') }}</span>
                    </p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500" />
                        <span>{{ $t('kesehatan.kpiActiveCasesSub') }}</span>
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('kesehatan.kpiQuarantine') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.quarantined }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.headUnit') }}</span>
                    </p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-red-600 dark:text-red-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-red-500" />
                        <span>{{ $t('kesehatan.kpiQuarantineSub') }}</span>
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('kesehatan.kpiHealed') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.healed }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.casesUnit') }}</span>
                    </p>
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                        <span>{{ $t('kesehatan.kpiHealedSub') }}</span>
                    </p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('kesehatan.kpiTotal') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.total }}
                        <span class="text-sm font-medium text-slate-400">{{ $t('common.archiveUnit') }}</span>
                    </p>
                    <p class="mt-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ $t('kesehatan.kpiTotalSub') }}
                    </p>
                </article>
            </section>

            <!-- [CTRL+F ANCHOR] FORM-INPUT-REKAM-MEDIS (Modul Bento 1 — Thumb-Friendly Icon Triage) -->
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] sm:p-6">
                <div class="mb-5 flex items-center gap-2">
                    <HeartPulse class="h-4 w-4 text-emerald-500" />
                    <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                        {{ $t('kesehatan.formTitle') }}
                    </h3>
                </div>

                <form class="space-y-5" @submit.prevent="submitMedicalRecord">
                    <!-- Icon-Based Triage Selector (3 Cards) -->
                    <div>
                        <p class="mb-2.5 text-xs font-bold text-slate-700 dark:text-slate-300">
                            {{ $t('kesehatan.triageStepLabel') }}
                        </p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3">
                            <!-- Kembung / Darurat -->
                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[72px] items-start gap-3 rounded-xl border p-3.5 text-start transition-colors',
                                    form.diagnosis_category === 'kembung'
                                        ? 'border-red-500 bg-red-50 text-red-900 dark:border-red-500/70 dark:bg-red-950/30 dark:text-red-200'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                ]"
                                @click="selectTriage('kembung')"
                            >
                                <AlertOctagon class="mt-0.5 h-5 w-5 shrink-0 text-red-500" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold">{{ $t('kesehatan.triageBloatTitle') }}</p>
                                    <p class="mt-0.5 text-[11px] leading-snug opacity-80">
                                        {{ $t('kesehatan.triageBloatDesc') }}
                                    </p>
                                </div>
                            </button>

                            <!-- Mastitis / Ambing -->
                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[72px] items-start gap-3 rounded-xl border p-3.5 text-start transition-colors',
                                    form.diagnosis_category === 'mastitis'
                                        ? 'border-amber-500 bg-amber-50 text-amber-900 dark:border-amber-500/70 dark:bg-amber-950/25 dark:text-amber-200'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                ]"
                                @click="selectTriage('mastitis')"
                            >
                                <Droplet class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold">{{ $t('kesehatan.triageMastitisTitle') }}</p>
                                    <p class="mt-0.5 text-[11px] leading-snug opacity-80">
                                        {{ $t('kesehatan.triageMastitisDesc') }}
                                    </p>
                                </div>
                            </button>

                            <!-- Medis / Vitamin / Buduk -->
                            <button
                                type="button"
                                :class="[
                                    'flex min-h-[72px] items-start gap-3 rounded-xl border p-3.5 text-start transition-colors',
                                    form.diagnosis_category === 'lainnya'
                                        ? 'border-sky-500 bg-sky-50 text-sky-900 dark:border-sky-500/70 dark:bg-sky-950/25 dark:text-sky-200'
                                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-300',
                                ]"
                                @click="selectTriage('lainnya')"
                            >
                                <Syringe class="mt-0.5 h-5 w-5 shrink-0 text-sky-500" />
                                <div class="min-w-0">
                                    <p class="text-sm font-bold">{{ $t('kesehatan.triageOtherTitle') }}</p>
                                    <p class="mt-0.5 text-[11px] leading-snug opacity-80">
                                        {{ $t('kesehatan.triageOtherDesc') }}
                                    </p>
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Goat Selector + Date + Officer -->
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                        <div class="lg:col-span-5">
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label for="med-goat" class="text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('kesehatan.goatIdLabel') }}
                                </label>
                                <input
                                    v-model="goatSearch"
                                    type="search"
                                    :placeholder="$t('kesehatan.goatFilterPlaceholder')"
                                    class="h-7 w-32 rounded-lg border border-slate-200 bg-white px-2 text-[11px] font-medium text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                            </div>
                            <!-- [CTRL+F ANCHOR] DARK-MODE-KESEHATAN-FORM-INPUTS -->
                            <select
                                id="med-goat"
                                v-model="form.kambing_id"
                                required
                                class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                            >
                                <option value="" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.selectGoatOption') }}</option>
                                <option
                                    v-for="goat in filteredGoats"
                                    :key="goat.id"
                                    :value="goat.id"
                                    class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                >
                                    {{ goat.tag_number }} — {{ goat.name }} ({{ goat.breed }} • {{ goat.status }})
                                </option>
                            </select>
                            <p v-if="form.errors.kambing_id" class="mt-1 text-xs font-semibold text-red-500">
                                {{ form.errors.kambing_id }}
                            </p>
                        </div>

                        <div class="lg:col-span-3">
                            <label for="med-date" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('kesehatan.examDateLabel') }}
                            </label>
                            <input
                                id="med-date"
                                v-model="form.record_date"
                                type="date"
                                required
                                class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                            />
                            <p v-if="form.errors.record_date" class="mt-1 text-xs font-semibold text-red-500">
                                {{ form.errors.record_date }}
                            </p>
                        </div>

                        <div class="lg:col-span-4">
                            <label for="med-officer" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('kesehatan.officerLabel') }}
                            </label>
                            <input
                                id="med-officer"
                                v-model="form.medical_officer"
                                type="text"
                                required
                                placeholder="Dwi Sis Setya"
                                class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                            />
                        </div>
                    </div>

                    <!-- Symptoms, Treatment & Dosage -->
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <label for="med-symptoms" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('kesehatan.symptomsLabel') }}
                            </label>
                            <textarea
                                id="med-symptoms"
                                v-model="form.clinical_symptoms"
                                rows="2"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                            />
                        </div>

                        <div>
                            <label for="med-treatment" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('kesehatan.treatmentLabel') }}
                            </label>
                            <textarea
                                id="med-treatment"
                                v-model="form.treatment_notes"
                                rows="2"
                                required
                                class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 items-end gap-4 lg:grid-cols-12">
                        <div class="lg:col-span-6">
                            <label for="med-dosage" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('kesehatan.dosageLabel') }}
                            </label>
                            <input
                                id="med-dosage"
                                v-model="form.medicine_dosage"
                                type="text"
                                :placeholder="$t('kesehatan.dosagePlaceholder')"
                                class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                            />
                        </div>

                        <!-- Quarantine Toggle Switch -->
                        <div class="lg:col-span-6">
                            <label class="flex min-h-[48px] cursor-pointer items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-2.5 select-none dark:border-amber-500/30 dark:bg-amber-950/15">
                                <div class="flex items-center gap-2.5">
                                    <ShieldAlert class="h-4 w-4 shrink-0 text-amber-600 dark:text-amber-400" />
                                    <div>
                                        <p class="text-xs font-bold text-slate-900 dark:text-white">
                                            {{ $t('kesehatan.quarantineToggleTitle') }}
                                        </p>
                                        <p class="text-[11px] text-amber-800 dark:text-amber-300/90">
                                            {{ $t('kesehatan.quarantineToggleSub') }}
                                        </p>
                                    </div>
                                </div>
                                <input
                                    v-model="form.is_quarantined"
                                    type="checkbox"
                                    class="h-5 w-5 rounded border-slate-300 text-amber-500 focus:ring-amber-500 dark:border-slate-600 dark:bg-slate-900"
                                />
                            </label>
                        </div>
                    </div>

                    <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800/80">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-6 text-sm font-bold text-white transition-colors hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500 sm:w-auto"
                        >
                            <Save class="h-4 w-4" />
                            <span>{{ form.processing ? $t('common.saving') : $t('kesehatan.saveMedicalBtn') }}</span>
                        </button>
                    </div>
                </form>
            </section>

            <!-- [CTRL+F ANCHOR] TABLE-RIWAYAT-MEDIS (Modul Bento 2 — Horizontal Swipe Bab 3.3) -->
            <section class="rounded-xl border border-slate-200 bg-white dark:border-slate-800/80 dark:bg-[#111827]">
                <div class="flex flex-col justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800/80 md:flex-row md:items-center">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ $t('kesehatan.historyTitle', { count: filteredRecords.length }) }}
                        </h3>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ $t('kesehatan.historySubtitle') }}
                        </p>
                    </div>

                    <!-- [CTRL+F ANCHOR] RESPONSIVE-KESEHATAN-TABLE-CONTROLS -->
                    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:flex-wrap sm:items-center">
                        <div class="relative w-full sm:w-48">
                            <Search class="pointer-events-none absolute start-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" />
                            <input
                                v-model="historySearch"
                                type="search"
                                :placeholder="$t('kesehatan.searchHistoryPlaceholder')"
                                class="h-10 w-full rounded-xl border border-slate-200 bg-white ps-8 pe-3 text-xs font-medium text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500 sm:h-9"
                            />
                        </div>

                        <select
                            v-model="historyFilter"
                            class="h-10 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark] sm:h-9 sm:w-auto"
                        >
                            <option value="all" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterAll') }}</option>
                            <option value="kembung" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterBloat') }}</option>
                            <option value="mastitis" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterMastitis') }}</option>
                            <option value="lainnya" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterOther') }}</option>
                            <option value="dalam_perawatan" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterInCare') }}</option>
                            <option value="sembuh" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.filterHealed') }}</option>
                        </select>
                    </div>
                </div>

                <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-KESEHATAN-TABLE -->
                <div class="p-3 sm:p-4">
                    <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-[840px] w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800/80 dark:text-slate-400">
                                <th class="px-5 py-3 text-start">{{ $t('common.date') }}</th>
                                <th class="px-4 py-3 text-start">{{ $t('kesehatan.colGoat') }}</th>
                                <th class="px-4 py-3 text-start">{{ $t('kesehatan.colSymptoms') }}</th>
                                <th class="px-4 py-3 text-start">{{ $t('kesehatan.colMedicine') }}</th>
                                <th class="px-4 py-3 text-start">{{ $t('common.status') }}</th>
                                <th class="px-5 py-3 text-end">{{ $t('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <tr v-if="filteredRecords.length === 0">
                                <td colspan="6" class="px-5 py-8 text-center text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('kesehatan.emptyHistory') }}
                                </td>
                            </tr>
                            <tr
                                v-for="rec in filteredRecords"
                                :key="rec.id"
                                class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-5 py-3.5 align-top text-xs font-semibold text-slate-900 dark:text-white whitespace-nowrap">
                                    {{ rec.display_date }}
                                </td>

                                <td class="px-4 py-3.5 align-top">
                                    <Link
                                        :href="`/ternak/${rec.kambing_id}`"
                                        class="font-mono text-xs font-bold text-emerald-600 hover:underline dark:text-emerald-400"
                                    >
                                        {{ rec.tag_number }}
                                    </Link>
                                    <p class="text-xs font-semibold text-slate-900 dark:text-white">
                                        {{ rec.goat_name }}
                                    </p>
                                    <p class="text-[11px] text-slate-400">{{ rec.breed }}</p>
                                </td>

                                <td class="max-w-[230px] px-4 py-3.5 align-top">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 text-xs font-bold uppercase',
                                            triageTextClass(rec.diagnosis_category),
                                        ]"
                                    >
                                        <span :class="['h-2 w-2 rounded-full', triageDotClass(rec.diagnosis_category)]" />
                                        {{ triageLabel(rec.diagnosis_category) }}
                                    </span>
                                    <p class="mt-1 line-clamp-2 text-xs text-slate-600 dark:text-slate-300">
                                        {{ rec.clinical_symptoms }}
                                    </p>
                                </td>

                                <td class="max-w-[260px] px-4 py-3.5 align-top">
                                    <p class="text-xs font-semibold text-slate-900 dark:text-white">
                                        {{ rec.medicine_dosage || $t('kesehatan.noDosage') }}
                                    </p>
                                    <p class="mt-0.5 line-clamp-2 text-xs text-slate-500 dark:text-slate-400">
                                        {{ rec.treatment_notes }}
                                    </p>
                                    <p class="mt-1 text-[11px] font-medium text-slate-400">
                                        {{ $t('kesehatan.officerPrefix') }} {{ rec.medical_officer }}
                                    </p>
                                </td>

                                <td class="px-4 py-3.5 align-top whitespace-nowrap">
                                    <span
                                        v-if="rec.healing_status === 'sembuh'"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                                    >
                                        <CheckCircle2 class="h-3.5 w-3.5" />
                                        {{ $t('kesehatan.statusHealed') }}
                                    </span>
                                    <span
                                        v-else-if="rec.is_quarantined"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-red-500" />
                                        {{ $t('kesehatan.statusQuarantine') }}
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400"
                                    >
                                        <span class="h-2 w-2 rounded-full bg-amber-500" />
                                        {{ $t('kesehatan.statusCare') }}
                                    </span>
                                </td>

                                <!-- [CTRL+F ANCHOR] ROW-ACTIONS-KESEHATAN-EDIT-DELETE -->
                                <td class="px-5 py-3.5 align-top text-end whitespace-nowrap">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 transition-colors hover:border-emerald-500/50 hover:text-emerald-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:text-emerald-400"
                                            @click="openEditModal(rec)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                            <span>{{ $t('common.edit') }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-red-300 bg-red-50 px-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/40 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-900/60"
                                            @click="openDeleteModal(rec)"
                                        >
                                            <Trash2 class="h-3.5 w-3.5" />
                                            <span>{{ $t('common.delete') }}</span>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-EDIT-REKAM-MEDIS -->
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
                    v-if="editingRecord"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="dialog"
                    aria-modal="true"
                    @click.self="closeEditModal"
                >
                    <div class="w-full max-w-lg rounded-xl border border-slate-200 bg-white text-slate-900 shadow-2xl dark:border-slate-800 dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800/80">
                            <div>
                                <p class="font-mono text-[11px] font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ editingRecord.tag_number }} &bull; {{ editingRecord.display_date }}
                                </p>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ $t('kesehatan.editModalTitle', { name: editingRecord.goat_name }) }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                                @click="closeEditModal"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <form class="space-y-4 p-5" @submit.prevent="submitEditRecord">
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('kesehatan.healingStatusLabel') }}
                                    </label>
                                    <select
                                        v-model="editForm.healing_status"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                    >
                                        <option value="dalam_perawatan" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.healingInCare') }}</option>
                                        <option value="sembuh" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.healingHealedOpt') }}</option>
                                    </select>
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('kesehatan.triageCategoryLabel') }}
                                    </label>
                                    <select
                                        v-model="editForm.diagnosis_category"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                    >
                                        <option value="kembung" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.triageBloatTitle') }}</option>
                                        <option value="mastitis" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.triageMastitisTitle') }}</option>
                                        <option value="lainnya" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('kesehatan.triageOtherTitle') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('kesehatan.dosageLabel') }}
                                    </label>
                                    <input
                                        v-model="editForm.medicine_dosage"
                                        type="text"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                    />
                                </div>

                                <div>
                                    <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('kesehatan.officerLabel') }}
                                    </label>
                                    <input
                                        v-model="editForm.medical_officer"
                                        type="text"
                                        required
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                    />
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('kesehatan.treatmentNotesLabel') }}
                                </label>
                                <textarea
                                    v-model="editForm.treatment_notes"
                                    rows="2"
                                    required
                                    class="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm font-medium text-slate-900 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                />
                            </div>

                            <label
                                v-if="editForm.healing_status === 'dalam_perawatan'"
                                class="flex cursor-pointer items-center gap-2.5 text-xs font-semibold text-slate-700 dark:text-slate-300"
                            >
                                <input
                                    v-model="editForm.is_quarantined"
                                    type="checkbox"
                                    class="h-4 w-4 rounded border-slate-300 text-amber-500"
                                />
                                <span>{{ $t('kesehatan.keepQuarantineLabel') }}</span>
                            </label>
                            <p v-else class="text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                {{ $t('kesehatan.autoRestoreNote') }}
                            </p>

                            <div class="flex flex-col-reverse gap-2 border-t border-slate-200 pt-4 dark:border-slate-800/80 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-300"
                                    @click="closeEditModal"
                                >
                                    {{ $t('common.cancel') }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="editForm.processing"
                                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <Save class="h-4 w-4" />
                                    <span>{{ editForm.processing ? $t('common.saving') : $t('common.saveChanges') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- [CTRL+F ANCHOR] MODAL-DELETE-REKAM-MEDIS -->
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
                    v-if="deletingRecord"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    @click.self="closeDeleteModal"
                >
                    <div class="w-full max-w-md rounded-xl border border-red-500/40 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-500/30 bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-600 uppercase dark:text-red-400">
                                        {{ $t('kesehatan.deleteModalEyebrow') }}
                                    </p>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('common.confirmDelete') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800"
                                @click="closeDeleteModal"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/30 dark:text-red-200">
                            {{ $t('kesehatan.deleteModalBody', { tag: deletingRecord.tag_number, name: deletingRecord.goat_name, date: deletingRecord.display_date }) }}
                        </p>

                        <div class="mt-5 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:text-slate-300"
                                @click="closeDeleteModal"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="button"
                                :disabled="deleteProcessing"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-60"
                                @click="confirmDeleteRecord"
                            >
                                <Trash2 class="h-4 w-4" />
                                <span>{{ deleteProcessing ? $t('common.deleting') : $t('common.yesDelete') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
