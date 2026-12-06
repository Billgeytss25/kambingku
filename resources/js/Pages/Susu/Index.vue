<!--
  [PAGE-DESCRIPTION] Halaman 6 (/susu): Rekapitulasi Perahan Susu 2 Sesi (Global & Per Ekor), Widget Kalkulator Konversi Botol 200ml & 1L, Grafik Tren 7–30 Hari vs Target 35L, Pemantauan Stok Ampas Tahu + Smart Alert WhatsApp Supir (0895806523737), dan Diagnosis Pintar Google Gemini API.
  [CTRL+F ANCHOR] PAGE-SUSU-REKAPITULASI
  [IMAGE-PLACEHOLDER] Menggunakan AppLayout, ikon Lucide, dan grafik SVG vektor ringan tanpa aset gambar eksternal.
-->

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    AlertTriangle,
    ArrowUpRight,
    Bot,
    Calculator,
    CloudSun,
    Droplets,
    MessageCircle,
    Milk,
    Minus,
    Package,
    Pencil,
    Plus,
    Save,
    Trash2,
    TrendingUp,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    todayForm: {
        type: Object,
        required: true,
    },
    summary: {
        type: Object,
        required: true,
    },
    history: {
        type: Array,
        default: () => [],
    },
    lactatingFemales: {
        type: Array,
        default: () => [],
    },
    individualLogs: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const page = usePage();

// [CTRL+F ANCHOR] STATE-FORM-INPUT-SUSU
const milkForm = useForm({
    recording_mode: 'global', // global | individual
    kambing_id: props.lactatingFemales[0]?.id || '',
    record_date: props.todayForm.record_date,
    session_morning: props.todayForm.session_morning,
    session_afternoon: props.todayForm.session_afternoon,
    weather_condition: props.todayForm.weather_condition || 'Cerah',
    feed_notes: props.todayForm.feed_notes || '',
});

const feedForm = useForm({
    action: 'restock', // restock | consume | set
    bags: 15,
    feed_notes: '',
});

const chartRange = ref(14); // 7 | 14 | 30
const hoveredPoint = ref(null);
const activeHistoryTab = ref('global'); // global | individual

// [CTRL+F ANCHOR] STATE-MODAL-EDIT-DELETE-SUSU
const editingRow = ref(null);
const deletingRow = ref(null);
const deletingProcessing = ref(false);

const editRowForm = useForm({
    session_morning: 0,
    session_afternoon: 0,
    weather_condition: '',
    feed_notes: '',
});

const editLiveTotal = computed(() => {
    const m = Number(editRowForm.session_morning) || 0;
    const a = Number(editRowForm.session_afternoon) || 0;
    return Math.max(0, Math.round((m + a) * 100) / 100);
});

// Reactive Total Liter Hari Ini (Pagi + Sore)
const liveTotalLiters = computed(() => {
    const morning = Number(milkForm.session_morning) || 0;
    const afternoon = Number(milkForm.session_afternoon) || 0;
    return Math.max(0, Math.round((morning + afternoon) * 100) / 100);
});

const isLiveDropTriggered = computed(() => {
    if (milkForm.recording_mode !== 'global') return false;
    return liveTotalLiters.value > 0 && liveTotalLiters.value <= (props.summary.targetLiters - 10);
});

// [CTRL+F ANCHOR] LOGIC-KALKULATOR-BOTOL-OTOMATIS
const calculatorBaseLiters = computed(() => {
    if (milkForm.recording_mode === 'global') {
        return liveTotalLiters.value;
    }
    return Number(props.summary.latestTotal) || 0;
});

const fullBottles200ml = computed(() => Math.floor(calculatorBaseLiters.value / 0.2));
const fullBottles1L = computed(() => Math.floor(calculatorBaseLiters.value / 1.0));
const mixBottles200ml = computed(() => Math.floor((calculatorBaseLiters.value * 0.6) / 0.2));
const mixBottles1L = computed(() => Math.floor((calculatorBaseLiters.value * 0.4) / 1.0));

// [CTRL+F ANCHOR] CONFIG-WHATSAPP-SUPIR-AMPAS-TAHU
const whatsappSupplierUrl = computed(() => {
    const raw = String(page.props.farmMeta?.supplierAmpasTahuWa || '62895806523737').replace(/\D/g, '');
    const waNumber = raw.startsWith('0') ? '62' + raw.slice(1) : (raw || '62895806523737');
    const message = encodeURIComponent(
        'Halo Pak, saya Dwi dari Peternakan Goate Farm Cirebon. Stok ampas tahu di kandang kami saat ini tersisa kritis (< 3 karung). Mohon info jadwal pengiriman kloter ampas tahu berikutnya ke kandang. Terima kasih.'
    );
    return `https://wa.me/${waNumber}?text=${message}`;
});

const feedProgressPercent = computed(() => {
    const std = Number(props.summary.weeklyStandardBags || 15);
    const bags = Number(props.summary.currentFeedBags || 0);
    return Math.min(100, Math.round((bags / std) * 100));
});

const diagnosisLines = computed(() => {
    const raw = props.summary.latestDiagnosis?.text || '';
    return raw
        .split('\n')
        .map((line) => line.trim())
        .filter((line) => line.length > 0);
});

// [CTRL+F ANCHOR] LOGIC-SVG-TREND-CHART
const chartSeries = computed(() => {
    return [...props.history].slice(0, chartRange.value).reverse();
});

const chartGeometry = computed(() => {
    const width = 700;
    const height = 220;
    const padLeft = 38;
    const padRight = 18;
    const padTop = 18;
    const padBottom = 30;
    const innerW = width - padLeft - padRight;
    const innerH = height - padTop - padBottom;

    const maxVal = Math.max(
        45,
        props.summary.targetLiters + 6,
        ...chartSeries.value.map((d) => Number(d.total_liters || 0))
    );

    const yFor = (val) => padTop + innerH - (Math.max(0, val) / maxVal) * innerH;
    const count = chartSeries.value.length;

    const points = chartSeries.value.map((item, idx) => {
        const x = count <= 1
            ? padLeft + innerW / 2
            : padLeft + (idx / (count - 1)) * innerW;
        const y = yFor(Number(item.total_liters || 0));
        return { ...item, x, y };
    });

    const linePath = points
        .map((p, idx) => `${idx === 0 ? 'M' : 'L'} ${p.x.toFixed(1)} ${p.y.toFixed(1)}`)
        .join(' ');

    const areaPath = points.length > 0
        ? `${linePath} L ${points[points.length - 1].x.toFixed(1)} ${(padTop + innerH).toFixed(1)} L ${points[0].x.toFixed(1)} ${(padTop + innerH).toFixed(1)} Z`
        : '';

    return {
        width,
        height,
        padLeft,
        padRight,
        padTop,
        padBottom,
        innerW,
        innerH,
        maxVal,
        targetY: yFor(props.summary.targetLiters),
        dropY: yFor(props.summary.targetLiters - 10),
        yTicks: [0, 15, 25, 35, Math.round(maxVal)].map((v) => ({ value: v, y: yFor(v) })),
        points,
        linePath,
        areaPath,
    };
});

const activePoint = computed(() => {
    if (hoveredPoint.value) return hoveredPoint.value;
    const pts = chartGeometry.value.points;
    return pts.length > 0 ? pts[pts.length - 1] : null;
});

function switchRecordingMode(mode) {
    milkForm.recording_mode = mode;
    milkForm.clearErrors();
    if (mode === 'individual') {
        milkForm.session_morning = 0.8;
        milkForm.session_afternoon = 0.6;
    } else {
        milkForm.session_morning = props.todayForm.session_morning;
        milkForm.session_afternoon = props.todayForm.session_afternoon;
    }
}

function submitMilkRecord() {
    milkForm.post('/susu', {
        preserveScroll: true,
    });
}

function selectFeedAction(action, defaultBags) {
    feedForm.action = action;
    feedForm.bags = defaultBags;
    feedForm.clearErrors();
}

function submitFeedStock() {
    feedForm.post('/susu/pakan', {
        preserveScroll: true,
    });
}

function openEditRowModal(row) {
    editingRow.value = row;
    editRowForm.session_morning = Number(row.session_morning);
    editRowForm.session_afternoon = Number(row.session_afternoon);
    editRowForm.weather_condition = row.weather_condition || 'Cerah';
    editRowForm.feed_notes = row.feed_notes || '';
    editRowForm.clearErrors();
}

function closeEditRowModal() {
    if (editRowForm.processing) return;
    editingRow.value = null;
}

function submitEditRow() {
    if (!editingRow.value) return;
    editRowForm.patch(`/susu/${editingRow.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingRow.value = null;
        },
    });
}

function openDeleteRowModal(row) {
    deletingRow.value = row;
}

function closeDeleteRowModal() {
    if (deletingProcessing.value) return;
    deletingRow.value = null;
}

function confirmDeleteRow() {
    if (!deletingRow.value) return;
    deletingProcessing.value = true;
    router.delete(`/susu/${deletingRow.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            deletingRow.value = null;
        },
        onFinish: () => {
            deletingProcessing.value = false;
        },
    });
}

function handleSusuKeydown(event) {
    if (event.key === 'Escape') {
        closeEditRowModal();
        closeDeleteRowModal();
    }
}

onMounted(() => {
    document.addEventListener('keydown', handleSusuKeydown);
});

onUnmounted(() => {
    document.removeEventListener('keydown', handleSusuKeydown);
});
</script>

<template>
    <Head :title="t('nav.susu')" />

    <AppLayout :page-title="t('nav.susu')">
        <!-- [CTRL+F ANCHOR] BENTO-SUSU-ROOT -->
        <div class="w-full space-y-5">
            <!-- [CTRL+F ANCHOR] I18N-SUSU-HEADER -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5 md:flex-row md:items-center md:p-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full bg-emerald-500" />
                        <span>{{ $t('susu.headerBadge', { target: summary.targetLiters.toFixed(0) }) }}</span>
                    </div>
                    <h2 class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ $t('susu.headerTitle') }}
                    </h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ $t('susu.headerSubtitle') }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-6 border-t border-slate-100 pt-3 dark:border-slate-800/80 md:border-t-0 md:pt-0">
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ $t('susu.avg7Days') }}</p>
                        <p class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ summary.sevenDayAvg.toFixed(1) }} <span class="text-xs font-medium text-slate-400">{{ $t('susu.perDayUnit') }}</span>
                        </p>
                    </div>
                    <div>
                        <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ $t('susu.avg30Days') }}</p>
                        <p class="text-xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ summary.thirtyDayAvg.toFixed(1) }} <span class="text-xs font-medium text-slate-400">{{ $t('susu.perDayUnit') }}</span>
                        </p>
                    </div>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-SMART-ALERT-PAKAN (< 3 Karung + WhatsApp Supir 62895806523737) -->
            <section
                v-if="summary.isFeedCritical"
                class="rounded-xl border border-red-300 bg-red-50 p-4 dark:border-red-500/40 dark:bg-red-950/30 sm:p-5"
                role="alert"
            >
                <div class="flex flex-col gap-3.5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-red-900 dark:text-red-300">
                                    {{ $t('susu.alertFeedTitle') }}
                                </h3>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500" />
                                    {{ $t('susu.alertFeedRemaining', { bags: summary.currentFeedBags, std: summary.weeklyStandardBags }) }}
                                </span>
                            </div>
                            <p class="text-xs font-medium leading-relaxed text-red-800 dark:text-slate-300">
                                {{ $t('susu.alertFeedBody', { bags: summary.currentFeedBags }) }}
                            </p>
                        </div>
                    </div>

                    <a
                        :href="whatsappSupplierUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-center text-xs font-bold text-white transition-colors hover:bg-red-700 sm:w-auto sm:text-sm"
                    >
                        <MessageCircle class="h-4 w-4 shrink-0" />
                        <span>{{ $t('susu.alertFeedWaBtn') }}</span>
                    </a>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-GEMINI-AI-DIAGNOSIS (Bab 6.0 Aturan 3 MPD v2) -->
            <section
                v-if="summary.latestDiagnosis"
                class="rounded-xl border border-emerald-300 bg-emerald-50/50 p-5 dark:border-emerald-500/40 dark:bg-[#111827]"
            >
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-3.5 dark:border-slate-800/80">
                    <div class="flex items-center gap-2.5">
                        <Bot class="h-5 w-5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white sm:text-base">
                                {{ $t('susu.geminiTitle') }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ $t('susu.geminiSubtitle', { date: summary.latestDiagnosis.display_date, total: summary.latestDiagnosis.total_liters.toFixed(1), bags: summary.latestDiagnosis.ampas_tahu_bags }) }}
                            </p>
                        </div>
                    </div>

                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                        {{ summary.isGeminiConfigured ? $t('susu.geminiLiveBadge') : $t('susu.geminiFallbackBadge') }}
                    </span>
                </div>

                <div class="mt-3.5 space-y-2 text-xs leading-relaxed text-slate-700 dark:text-slate-200 sm:text-sm">
                    <p v-for="(line, idx) in diagnosisLines" :key="idx">
                        {{ line }}
                    </p>
                </div>
            </section>

            <!-- Bento Row 1: Modul 1 (Form Input 2 Sesi) + Modul 2 (Kalkulator Botol Otomatis) -->
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] FORM-INPUT-SUSU (Modul Bento 1) -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Milk class="h-4 w-4 text-emerald-500" />
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $t('susu.formTitle') }}
                            </h3>
                        </div>

                        <!-- [CTRL+F ANCHOR] MOBILE-FULLWIDTH-SUSU-MODE-TOGGLE -->
                        <div class="inline-flex w-full rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-800 dark:bg-slate-950 sm:w-auto">
                            <button
                                type="button"
                                :class="[
                                    'min-h-[38px] flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors sm:flex-none',
                                    milkForm.recording_mode === 'global'
                                        ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 dark:text-slate-400',
                                ]"
                                @click="switchRecordingMode('global')"
                            >
                                {{ $t('susu.modeGlobal') }}
                            </button>
                            <button
                                type="button"
                                :class="[
                                    'min-h-[38px] flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors sm:flex-none',
                                    milkForm.recording_mode === 'individual'
                                        ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-600 dark:text-slate-400',
                                ]"
                                @click="switchRecordingMode('individual')"
                            >
                                {{ $t('susu.modeIndividual') }}
                            </button>
                        </div>
                    </div>

                    <form class="space-y-4" @submit.prevent="submitMilkRecord">
                        <!-- Date + Optional Goat Selector / Weather -->
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="milk-date" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.recordDateLabel') }}
                                </label>
                                <!-- [CTRL+F ANCHOR] DARK-MODE-SUSU-FORM-INPUTS -->
                                <input
                                    id="milk-date"
                                    v-model="milkForm.record_date"
                                    type="date"
                                    required
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                />
                                <p v-if="milkForm.errors.record_date" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ milkForm.errors.record_date }}
                                </p>
                            </div>

                            <div v-if="milkForm.recording_mode === 'individual'">
                                <label for="milk-goat" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.selectLactatingLabel') }}
                                </label>
                                <select
                                    id="milk-goat"
                                    v-model="milkForm.kambing_id"
                                    required
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                >
                                    <option
                                        v-for="goat in lactatingFemales"
                                        :key="goat.id"
                                        :value="goat.id"
                                        class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200"
                                    >
                                        {{ goat.tag_number }} — {{ goat.name }} ({{ goat.breed }}){{ goat.is_superior_breeding ? ' ⭐' : '' }}
                                    </option>
                                </select>
                            </div>

                            <div v-else>
                                <label for="milk-weather" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.weatherLabel') }}
                                </label>
                                <div class="relative">
                                    <CloudSun class="pointer-events-none absolute start-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                                    <select
                                        id="milk-weather"
                                        v-model="milkForm.weather_condition"
                                        class="h-12 w-full rounded-xl border border-slate-200 bg-white ps-10 pe-3.5 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                    >
                                        <option value="Cerah" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('susu.weatherSunny') }}</option>
                                        <option value="Panas Terik" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('susu.weatherHot') }}</option>
                                        <option value="Mendung / Lembap" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('susu.weatherHumid') }}</option>
                                        <option value="Hujan Deras" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('susu.weatherRainy') }}</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Thumb-Friendly 2-Session Decimal Inputs (h-12, step="0.1", inputmode="decimal") -->
                        <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                            <div>
                                <label for="session-morning" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.morningLabel') }}
                                </label>
                                <input
                                    id="session-morning"
                                    v-model.number="milkForm.session_morning"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.1"
                                    min="0"
                                    required
                                    placeholder="20.4"
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-lg font-bold text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                                <p v-if="milkForm.errors.session_morning" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ milkForm.errors.session_morning }}
                                </p>
                            </div>

                            <div>
                                <label for="session-afternoon" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.afternoonLabel') }}
                                </label>
                                <input
                                    id="session-afternoon"
                                    v-model.number="milkForm.session_afternoon"
                                    type="number"
                                    inputmode="decimal"
                                    step="0.1"
                                    min="0"
                                    required
                                    placeholder="15.1"
                                    class="h-12 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-lg font-bold text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                                <p v-if="milkForm.errors.session_afternoon" class="mt-1 text-xs font-semibold text-red-500">
                                    {{ milkForm.errors.session_afternoon }}
                                </p>
                            </div>
                        </div>

                        <!-- Live Reactive Total Strip -->
                        <div class="flex flex-wrap items-center justify-between gap-3 border-y border-slate-100 py-3.5 dark:border-slate-800/80">
                            <div>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('susu.liveTotalLabel') }}
                                </p>
                                <p
                                    v-if="isLiveDropTriggered"
                                    class="mt-0.5 text-xs font-semibold text-amber-600 dark:text-amber-400"
                                >
                                    {{ $t('susu.liveDropNotice') }}
                                </p>
                            </div>
                            <p class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ liveTotalLiters.toFixed(1) }}
                                <span class="text-sm font-medium text-slate-400">{{ $t('common.literUnit') }}</span>
                            </p>
                        </div>

                        <!-- Optional Feed / Field Notes -->
                        <div>
                            <label for="milk-notes" class="mb-1.5 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                {{ $t('susu.notesLabel') }}
                            </label>
                            <input
                                id="milk-notes"
                                v-model="milkForm.feed_notes"
                                type="text"
                                maxlength="255"
                                :placeholder="$t('susu.notesPlaceholder')"
                                class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                            />
                        </div>

                        <div class="flex justify-end pt-1">
                            <button
                                type="submit"
                                :disabled="milkForm.processing"
                                class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-5 text-sm font-bold text-white transition-colors hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500 sm:w-auto"
                            >
                                <Save class="h-4 w-4" />
                                <span>
                                    {{ milkForm.processing ? $t('common.saving') : (milkForm.recording_mode === 'global' ? $t('susu.saveGlobalBtn') : $t('susu.saveIndividualBtn')) }}
                                </span>
                            </button>
                        </div>
                    </form>
                </article>

                <!-- [CTRL+F ANCHOR] WIDGET-KALKULATOR-BOTOL (Modul Bento 2 — Bab 6.0 Aturan 4 PRD) -->
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-5">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Calculator class="h-4 w-4 text-emerald-500" />
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $t('susu.calcTitle') }}
                                </h3>
                            </div>
                            <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">
                                {{ calculatorBaseLiters.toFixed(1) }} L
                            </span>
                        </div>
                        <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ $t('susu.calcSubtitle') }}
                        </p>

                        <!-- High-Contrast Large Typography Metrics (No Nested Cards) -->
                        <div class="mt-5 divide-y divide-slate-100 dark:divide-slate-800/80">
                            <div class="pb-4">
                                <div class="flex items-center justify-between text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <span>{{ $t('susu.bottle200Title') }}</span>
                                    <span class="font-mono text-[11px]">Total / 0.2 L</span>
                                </div>
                                <div class="mt-1.5 flex items-baseline gap-2">
                                    <span class="text-4xl font-bold tracking-tight text-slate-900 dark:text-white">
                                        {{ fullBottles200ml }}
                                    </span>
                                    <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                                        {{ $t('susu.bottle200Unit') }}
                                    </span>
                                </div>
                            </div>

                            <div class="py-4">
                                <div class="flex items-center justify-between text-xs font-medium text-slate-500 dark:text-slate-400">
                                    <span>{{ $t('susu.bottle1LTitle') }}</span>
                                    <span class="font-mono text-[11px]">Total / 1.0 L</span>
                                </div>
                                <div class="mt-1.5 flex items-baseline gap-2">
                                    <span class="text-4xl font-bold tracking-tight text-slate-900 dark:text-white">
                                        {{ fullBottles1L }}
                                    </span>
                                    <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                                        {{ $t('susu.bottle1LUnit') }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bab 6.0 Aturan 4 MPD v2: 60/40 Split Packaging Simulation -->
                    <div class="border-t border-slate-100 pt-4 dark:border-slate-800/80">
                        <p class="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                            {{ $t('susu.mixTitle') }}
                        </p>
                        <div class="mt-2 flex items-center justify-between text-xs font-medium text-slate-600 dark:text-slate-300">
                            <span>
                                <strong class="text-slate-900 dark:text-white">{{ mixBottles200ml }}</strong> {{ $t('common.bottlesShort') }} 200 ml (60%)
                            </span>
                            <span class="text-slate-400">+</span>
                            <span>
                                <strong class="text-slate-900 dark:text-white">{{ mixBottles1L }}</strong> {{ $t('common.bottlesShort') }} 1 L (40%)
                            </span>
                        </div>
                    </div>
                </article>
            </section>

            <!-- Bento Row 2: Modul 3 (Grafik Tren 7-30 Hari) + Modul 4 (Stok Ampas Tahu) -->
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] CHART-TREN-SUSU (Modul Bento 3 — Pure Crisp SVG Trend Chart) -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-8">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <TrendingUp class="h-4 w-4 text-emerald-500" />
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $t('susu.chartTitle', { days: chartSeries.length }) }}
                                </h3>
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('susu.chartSubtitle', { target: summary.targetLiters }) }}
                                </p>
                            </div>
                        </div>

                        <div class="inline-flex rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-800 dark:bg-slate-950">
                            <button
                                v-for="days in [7, 14, 30]"
                                :key="days"
                                type="button"
                                :class="[
                                    'rounded-md px-2.5 py-1 text-xs font-semibold transition-colors',
                                    chartRange === days
                                        ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                        : 'text-slate-500 dark:text-slate-400',
                                ]"
                                @click="chartRange = days"
                            >
                                {{ days }}{{ $t('susu.chartDaySuffix') }}
                            </button>
                        </div>
                    </div>

                    <!-- Active Selected/Hovered Day Readout -->
                    <div
                        v-if="activePoint"
                        class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-500 dark:text-slate-400"
                    >
                        <span>
                            {{ $t('common.date') }}: <strong class="text-slate-900 dark:text-white">{{ activePoint.display_date }}</strong>
                        </span>
                        <span>
                            {{ $t('common.morning') }} <strong class="text-slate-800 dark:text-slate-200">{{ activePoint.session_morning.toFixed(1) }} L</strong>
                            &bull; {{ $t('common.afternoon') }} <strong class="text-slate-800 dark:text-slate-200">{{ activePoint.session_afternoon.toFixed(1) }} L</strong>
                            &bull; {{ $t('common.total') }} <strong :class="activePoint.is_drop_alert ? 'text-red-500' : 'text-emerald-500'">{{ activePoint.total_liters.toFixed(1) }} L</strong>
                            &bull; {{ $t('susu.colFeed') }}: <strong class="text-slate-800 dark:text-slate-200">{{ activePoint.ampas_tahu_bags }} {{ $t('common.bagsShort') }}</strong>
                        </span>
                    </div>

                    <!-- Responsive SVG Chart -->
                    <div class="w-full overflow-x-auto">
                        <svg
                            :viewBox="`0 0 ${chartGeometry.width} ${chartGeometry.height}`"
                            class="h-56 w-full min-w-[460px] select-none"
                            role="img"
                            aria-label="Grafik tren produksi susu harian Goate Farm"
                        >
                            <defs>
                                <linearGradient id="milkAreaGrad" x1="0" y1="0" x2="0" y2="1">
                                    <stop offset="0%" stop-color="#10B981" stop-opacity="0.28" />
                                    <stop offset="100%" stop-color="#10B981" stop-opacity="0.0" />
                                </linearGradient>
                            </defs>

                            <!-- Horizontal Gridlines & Y Labels -->
                            <g v-for="tick in chartGeometry.yTicks" :key="tick.value">
                                <line
                                    :x1="chartGeometry.padLeft"
                                    :x2="chartGeometry.width - chartGeometry.padRight"
                                    :y1="tick.y"
                                    :y2="tick.y"
                                    stroke="currentColor"
                                    class="text-slate-200 dark:text-slate-800"
                                    stroke-width="1"
                                />
                                <text
                                    :x="chartGeometry.padLeft - 8"
                                    :y="tick.y + 4"
                                    text-anchor="end"
                                    class="fill-slate-400 text-[10px] font-medium"
                                >
                                    {{ tick.value }}L
                                </text>
                            </g>

                            <!-- Target 35L Reference Line -->
                            <line
                                :x1="chartGeometry.padLeft"
                                :x2="chartGeometry.width - chartGeometry.padRight"
                                :y1="chartGeometry.targetY"
                                :y2="chartGeometry.targetY"
                                stroke="#10B981"
                                stroke-width="1.5"
                                stroke-dasharray="5 4"
                            />
                            <text
                                :x="chartGeometry.width - chartGeometry.padRight"
                                :y="chartGeometry.targetY - 5"
                                text-anchor="end"
                                class="fill-emerald-500 text-[10px] font-bold"
                            >
                                Target {{ summary.targetLiters }}L
                            </text>

                            <!-- Drop Alert 25L Threshold Line -->
                            <line
                                :x1="chartGeometry.padLeft"
                                :x2="chartGeometry.width - chartGeometry.padRight"
                                :y1="chartGeometry.dropY"
                                :y2="chartGeometry.dropY"
                                stroke="#EF4444"
                                stroke-width="1"
                                stroke-dasharray="3 4"
                                opacity="0.7"
                            />

                            <!-- Area & Line Path -->
                            <path
                                v-if="chartGeometry.areaPath"
                                :d="chartGeometry.areaPath"
                                fill="url(#milkAreaGrad)"
                            />
                            <path
                                v-if="chartGeometry.linePath"
                                :d="chartGeometry.linePath"
                                fill="none"
                                stroke="#10B981"
                                stroke-width="2.5"
                                stroke-linecap="round"
                                stroke-linejoin="round"
                            />

                            <!-- Interactive Data Points -->
                            <g v-for="(pt, idx) in chartGeometry.points" :key="pt.id">
                                <circle
                                    :cx="pt.x"
                                    :cy="pt.y"
                                    :r="activePoint && activePoint.id === pt.id ? 5.5 : 3.5"
                                    :fill="pt.is_drop_alert ? '#EF4444' : '#10B981'"
                                    class="cursor-pointer transition-all"
                                    @mouseenter="hoveredPoint = pt"
                                    @click="hoveredPoint = pt"
                                />
                                <text
                                    v-if="chartGeometry.points.length <= 10 || idx % Math.ceil(chartGeometry.points.length / 7) === 0 || idx === chartGeometry.points.length - 1"
                                    :x="pt.x"
                                    :y="chartGeometry.height - 8"
                                    text-anchor="middle"
                                    class="fill-slate-400 text-[10px] font-medium"
                                >
                                    {{ pt.short_date }}
                                </text>
                            </g>
                        </svg>
                    </div>
                </article>

                <!-- [CTRL+F ANCHOR] FORM-STOK-AMPAS-TAHU (Modul Bento 4 — Pemantauan Stok Mingguan) -->
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-4">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <Package class="h-4 w-4 text-amberGold-500" />
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $t('susu.feedStockTitle') }}
                                </h3>
                            </div>
                            <span
                                :class="[
                                    'inline-flex items-center gap-1.5 text-[11px] font-semibold',
                                    summary.isFeedCritical
                                        ? 'text-red-600 dark:text-red-400'
                                        : 'text-emerald-600 dark:text-emerald-400',
                                ]"
                            >
                                <span
                                    :class="[
                                        'h-1.5 w-1.5 rounded-full',
                                        summary.isFeedCritical ? 'bg-red-500' : 'bg-emerald-500',
                                    ]"
                                />
                                {{ summary.isFeedCritical ? $t('susu.feedCriticalBadge') : $t('susu.feedSafeBadge') }}
                            </span>
                        </div>

                        <div class="mt-3 flex items-baseline gap-2">
                            <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                                {{ summary.currentFeedBags }}/{{ summary.weeklyStandardBags }}
                            </span>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ $t('susu.feedBagsApprox', { kg: summary.currentFeedBags * 50 }) }}
                            </span>
                        </div>

                        <div class="mt-2.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div
                                :class="[
                                    'h-full rounded-full transition-all duration-500',
                                    summary.isFeedCritical ? 'bg-red-500' : 'bg-emerald-500',
                                ]"
                                :style="{ width: feedProgressPercent + '%' }"
                            />
                        </div>

                        <!-- Action Mode Selector -->
                        <form class="mt-5 space-y-3.5" @submit.prevent="submitFeedStock">
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    :class="[
                                        'inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border text-xs font-bold transition-colors',
                                        feedForm.action === 'restock'
                                            ? 'border-emerald-500 bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
                                            : 'border-slate-200 text-slate-600 dark:border-slate-800 dark:text-slate-400',
                                    ]"
                                    @click="selectFeedAction('restock', 15)"
                                >
                                    <Plus class="h-3.5 w-3.5" />
                                    <span>{{ $t('susu.feedRestockBtn') }}</span>
                                </button>
                                <button
                                    type="button"
                                    :class="[
                                        'inline-flex h-10 items-center justify-center gap-1.5 rounded-lg border text-xs font-bold transition-colors',
                                        feedForm.action === 'consume'
                                            ? 'border-amber-500 bg-amber-50 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300'
                                            : 'border-slate-200 text-slate-600 dark:border-slate-800 dark:text-slate-400',
                                    ]"
                                    @click="selectFeedAction('consume', 2)"
                                >
                                    <Minus class="h-3.5 w-3.5" />
                                    <span>{{ $t('susu.feedConsumeBtn') }}</span>
                                </button>
                            </div>

                            <div>
                                <label for="feed-bags" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ feedForm.action === 'restock' ? $t('susu.feedRestockLabel') : $t('susu.feedConsumeLabel') }}
                                </label>
                                <input
                                    id="feed-bags"
                                    v-model.number="feedForm.bags"
                                    type="number"
                                    inputmode="numeric"
                                    min="1"
                                    max="100"
                                    required
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3.5 text-base font-bold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="feedForm.processing"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-4 text-xs font-bold text-white transition-colors hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                            >
                                <Save class="h-4 w-4" />
                                <span>{{ feedForm.processing ? $t('susu.feedUpdatingBtn') : $t('susu.feedUpdateBtn') }}</span>
                            </button>
                        </form>
                    </div>

                    <a
                        :href="whatsappSupplierUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mt-4 inline-flex items-center justify-between border-t border-slate-100 pt-3 text-xs font-semibold text-slate-600 hover:text-emerald-500 dark:border-slate-800/80 dark:text-slate-400 dark:hover:text-emerald-400"
                    >
                        <span>{{ $t('susu.feedDriverLink') }}</span>
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </a>
                </article>
            </section>

            <!-- [CTRL+F ANCHOR] TABLE-RIWAYAT-SUSU (Single-layer Bento Table, Horizontal Swipe Bab 3.3) -->
            <section class="rounded-xl border border-slate-200 bg-white dark:border-slate-800/80 dark:bg-[#111827]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800/80">
                    <div class="flex items-center gap-2">
                        <Droplets class="h-4 w-4 text-emerald-500" />
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ $t('susu.historyTitle') }}
                        </h3>
                    </div>

                    <div class="inline-flex w-full rounded-lg border border-slate-200 bg-slate-50 p-0.5 dark:border-slate-800 dark:bg-slate-950 sm:w-auto">
                        <button
                            type="button"
                            :class="[
                                'min-h-[38px] flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors sm:flex-none',
                                activeHistoryTab === 'global'
                                    ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                    : 'text-slate-500 dark:text-slate-400',
                            ]"
                            @click="activeHistoryTab = 'global'"
                        >
                            {{ $t('susu.tabGlobal', { count: history.length }) }}
                        </button>
                        <button
                            type="button"
                            :class="[
                                'min-h-[38px] flex-1 rounded-md px-3 py-1.5 text-xs font-semibold transition-colors sm:flex-none',
                                activeHistoryTab === 'individual'
                                    ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                    : 'text-slate-500 dark:text-slate-400',
                            ]"
                            @click="activeHistoryTab = 'individual'"
                        >
                            {{ $t('susu.tabIndividual', { count: individualLogs.length }) }}
                        </button>
                    </div>
                </div>

                <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-SUSU-GLOBAL-TABLE -->
                <div v-if="activeHistoryTab === 'global'" class="p-3 sm:p-4">
                    <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-[840px] w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800/80 dark:text-slate-400">
                                <th class="px-5 py-3 text-start">{{ $t('common.date') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('susu.colMorning') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('susu.colAfternoon') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('common.total') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('susu.colBottles') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('susu.colFeed') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('susu.colStatusAi') }}</th>
                                <th class="px-5 py-3 text-end">{{ $t('common.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <tr
                                v-for="row in history"
                                :key="row.id"
                                class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-5 py-3 font-semibold text-slate-900 dark:text-white">
                                    {{ row.display_date }}
                                    <span v-if="row.weather_condition" class="block text-[11px] font-normal text-slate-400">
                                        {{ row.weather_condition }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-end text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ row.session_morning.toFixed(1) }} L
                                </td>
                                <td class="px-4 py-3 text-end text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ row.session_afternoon.toFixed(1) }} L
                                </td>
                                <td
                                    :class="[
                                        'px-4 py-3 text-end font-bold',
                                        row.is_drop_alert ? 'text-red-500' : 'text-slate-900 dark:text-white',
                                    ]"
                                >
                                    {{ row.total_liters.toFixed(1) }} L
                                </td>
                                <td class="px-4 py-3 text-end text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ Math.floor(row.total_liters / 0.2) }} / {{ Math.floor(row.total_liters) }} {{ $t('common.bottlesShort') }}
                                </td>
                                <td class="px-4 py-3 text-end text-xs font-semibold text-slate-700 dark:text-slate-300">
                                    {{ row.ampas_tahu_bags }} {{ $t('common.bagsShort') }}
                                </td>
                                <td class="px-4 py-3 text-end">
                                    <span
                                        v-if="row.gemini_diagnosis"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-amber-600 dark:text-amber-400"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500" />
                                        {{ $t('susu.statusAi') }}
                                    </span>
                                    <span
                                        v-else-if="row.is_feed_critical"
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-red-500" />
                                        {{ $t('susu.statusCritical') }}
                                    </span>
                                    <span
                                        v-else
                                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500" />
                                        {{ $t('susu.statusStable') }}
                                    </span>
                                </td>
                                <!-- [CTRL+F ANCHOR] ROW-ACTIONS-SUSU-EDIT-DELETE -->
                                <td class="px-5 py-3 text-end">
                                    <div class="inline-flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 transition-colors hover:border-emerald-500/50 hover:text-emerald-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-emerald-500/50 dark:hover:text-emerald-400"
                                            :title="$t('common.edit')"
                                            @click="openEditRowModal(row)"
                                        >
                                            <Pencil class="h-3.5 w-3.5" />
                                            <span>{{ $t('common.edit') }}</span>
                                        </button>
                                        <button
                                            type="button"
                                            class="inline-flex h-8 items-center gap-1 rounded-lg border border-red-300 bg-red-50 px-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-100 dark:border-red-500/40 dark:bg-red-950/40 dark:text-red-400 dark:hover:bg-red-900/60"
                                            :title="$t('common.delete')"
                                            @click="openDeleteRowModal(row)"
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

                <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-SUSU-INDIVIDUAL-TABLE -->
                <div v-else class="p-3 sm:p-4">
                    <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-[640px] w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800/80 dark:text-slate-400">
                                <th class="px-5 py-3 text-start">{{ $t('common.date') }}</th>
                                <th class="px-4 py-3 text-start">{{ $t('susu.colLactating') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('common.morning') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('common.afternoon') }}</th>
                                <th class="px-4 py-3 text-end">{{ $t('common.total') }}</th>
                                <th class="px-5 py-3 text-start">{{ $t('common.notes') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <tr v-if="individualLogs.length === 0">
                                <td colspan="6" class="px-5 py-8 text-center text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('susu.emptyIndividual') }}
                                </td>
                            </tr>
                            <tr
                                v-for="log in individualLogs"
                                :key="log.id"
                                class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-5 py-3 text-xs font-semibold text-slate-900 dark:text-white">
                                    {{ log.display_date }}
                                </td>
                                <td class="px-4 py-3">
                                    <Link
                                        :href="`/ternak/${log.kambing_id}`"
                                        class="text-xs font-bold text-emerald-600 hover:underline dark:text-emerald-400"
                                    >
                                        {{ log.tag_number }} &bull; {{ log.goat_name }} ({{ log.breed }})
                                    </Link>
                                </td>
                                <td class="px-4 py-3 text-end text-xs text-slate-600 dark:text-slate-300">
                                    {{ log.session_morning.toFixed(2) }} L
                                </td>
                                <td class="px-4 py-3 text-end text-xs text-slate-600 dark:text-slate-300">
                                    {{ log.session_afternoon.toFixed(2) }} L
                                </td>
                                <td class="px-4 py-3 text-end text-xs font-bold text-slate-900 dark:text-white">
                                    {{ log.total_liters.toFixed(2) }} L
                                </td>
                                <td class="px-5 py-3 text-xs text-slate-500 dark:text-slate-400">
                                    {{ log.notes || '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    </div>
                </div>
            </section>
        </div>

        <!-- [CTRL+F ANCHOR] MODAL-EDIT-PERAHAN-SUSU -->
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
                    v-if="editingRow"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-susu-title"
                    @click.self="closeEditRowModal"
                >
                    <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white text-slate-900 shadow-2xl dark:border-slate-800 dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800/80">
                            <div>
                                <p class="text-[11px] font-bold tracking-wider text-emerald-600 uppercase dark:text-emerald-400">
                                    {{ $t('susu.editModalEyebrow') }}
                                </p>
                                <h3 id="edit-susu-title" class="text-base font-bold text-slate-900 dark:text-white">
                                    {{ $t('susu.editModalTitle', { date: editingRow.display_date }) }}
                                </h3>
                            </div>
                            <button
                                type="button"
                                :disabled="editRowForm.processing"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="closeEditRowModal"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <form class="space-y-4 p-5" @submit.prevent="submitEditRow">
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="edit-morning" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('susu.editMorningLabel') }}
                                    </label>
                                    <input
                                        id="edit-morning"
                                        v-model.number="editRowForm.session_morning"
                                        type="number"
                                        inputmode="decimal"
                                        step="0.1"
                                        min="0"
                                        required
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-base font-bold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                    />
                                    <p v-if="editRowForm.errors.session_morning" class="mt-1 text-xs text-red-500">
                                        {{ editRowForm.errors.session_morning }}
                                    </p>
                                </div>

                                <div>
                                    <label for="edit-afternoon" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('susu.editAfternoonLabel') }}
                                    </label>
                                    <input
                                        id="edit-afternoon"
                                        v-model.number="editRowForm.session_afternoon"
                                        type="number"
                                        inputmode="decimal"
                                        step="0.1"
                                        min="0"
                                        required
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-base font-bold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100"
                                    />
                                    <p v-if="editRowForm.errors.session_afternoon" class="mt-1 text-xs text-red-500">
                                        {{ editRowForm.errors.session_afternoon }}
                                    </p>
                                </div>
                            </div>

                            <!-- Live Recalculated Total -->
                            <div class="flex items-center justify-between border-y border-slate-100 py-3 dark:border-slate-800/80">
                                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                    {{ $t('susu.editNewTotal') }}
                                </span>
                                <span class="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">
                                    {{ editLiveTotal.toFixed(1) }} <span class="text-xs font-medium text-slate-400">{{ $t('common.literUnit') }}</span>
                                </span>
                            </div>

                            <div>
                                <label for="edit-notes" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('susu.notesLabel') }}
                                </label>
                                <input
                                    id="edit-notes"
                                    v-model="editRowForm.feed_notes"
                                    type="text"
                                    maxlength="255"
                                    :placeholder="$t('susu.editNotesPlaceholder')"
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                            </div>

                            <div class="flex flex-col-reverse gap-2.5 border-t border-slate-200 pt-4 dark:border-slate-800/80 sm:flex-row sm:justify-end">
                                <button
                                    type="button"
                                    :disabled="editRowForm.processing"
                                    class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                    @click="closeEditRowModal"
                                >
                                    {{ $t('common.cancel') }}
                                </button>
                                <button
                                    type="submit"
                                    :disabled="editRowForm.processing"
                                    class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 text-xs font-bold text-white hover:bg-emerald-700 disabled:opacity-60"
                                >
                                    <Save class="h-4 w-4" />
                                    <span>{{ editRowForm.processing ? $t('common.saving') : $t('susu.saveCorrectionBtn') }}</span>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </Transition>
        </Teleport>

        <!-- [CTRL+F ANCHOR] MODAL-DELETE-PERAHAN-SUSU -->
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
                    v-if="deletingRow"
                    class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 p-4 backdrop-blur-xs"
                    role="alertdialog"
                    aria-modal="true"
                    aria-labelledby="delete-susu-title"
                    @click.self="closeDeleteRowModal"
                >
                    <div class="w-full max-w-md rounded-xl border border-red-500/40 bg-white p-6 text-slate-900 shadow-2xl dark:bg-[#111827] dark:text-slate-100">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-red-500/30 bg-red-50 text-red-600 dark:bg-red-950/50 dark:text-red-400">
                                    <AlertTriangle class="h-5 w-5" />
                                </div>
                                <div>
                                    <p class="text-[11px] font-bold tracking-wider text-red-600 uppercase dark:text-red-400">
                                        {{ $t('susu.deleteModalEyebrow') }}
                                    </p>
                                    <h3 id="delete-susu-title" class="text-base font-bold text-slate-900 dark:text-white">
                                        {{ $t('common.confirmDelete') }}
                                    </h3>
                                </div>
                            </div>
                            <button
                                type="button"
                                :disabled="deletingProcessing"
                                class="inline-flex h-8 w-8 items-center justify-center rounded-lg text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 dark:hover:text-white"
                                @click="closeDeleteRowModal"
                            >
                                <X class="h-4 w-4" />
                            </button>
                        </div>

                        <p class="mt-4 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm leading-relaxed text-red-900 dark:border-red-500/30 dark:bg-red-950/30 dark:text-red-200">
                            {{ $t('susu.deleteModalBody', { date: deletingRow.display_date }) }}
                        </p>

                        <div class="mt-5 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                            <button
                                type="button"
                                :disabled="deletingProcessing"
                                class="inline-flex h-10 items-center justify-center rounded-lg border border-slate-200 px-4 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                                @click="closeDeleteRowModal"
                            >
                                {{ $t('common.cancel') }}
                            </button>
                            <button
                                type="button"
                                :disabled="deletingProcessing"
                                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-lg bg-red-600 px-4 text-xs font-bold text-white hover:bg-red-700 disabled:opacity-60"
                                @click="confirmDeleteRow"
                            >
                                <Trash2 class="h-4 w-4" />
                                <span>{{ deletingProcessing ? $t('common.deleting') : $t('susu.deleteConfirmBtn') }}</span>
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </AppLayout>
</template>
