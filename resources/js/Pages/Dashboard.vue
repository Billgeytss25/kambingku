<!--
  [PAGE-DESCRIPTION] Halaman 2 (/dashboard): Dashboard Manajerial KambingKu bergaya Bento Grid Modular Minimalist (Single-Layer Surface bg-[#111827] border-slate-800/80 rounded-xl, tanpa nested cards, tipografi metrik tajam 100 Ekor / 35.5 L / 2 Ekor / 2/15 Karung, Modul Bento Darurat Pakan, Komposisi 4 Ras, Pantauan Medis, Jadwal Rutin, dan Histori Susu 7 Hari).
  [CTRL+F ANCHOR] PAGE-DASHBOARD-BENTO-GRID
  [IMAGE-PLACEHOLDER]
    - Logo Adaptif, Avatar Pengguna, & Lencana Mitra Goate Farm (/images/partners/logo_goate.jpeg) dimuat melalui AppLayout.vue.
-->

<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    AlertTriangle,
    ArrowUpRight,
    CheckCircle2,
    Clock,
    ClipboardPlus,
    MessageCircle,
    Milk,
} from 'lucide-vue-next';

const props = defineProps({
    kpi: {
        type: Object,
        required: true,
    },
    breedBreakdown: {
        type: Array,
        default: () => [],
    },
    milkHistory: {
        type: Array,
        default: () => [],
    },
    activeMedical: {
        type: Array,
        default: () => [],
    },
    schedules: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();
const page = usePage();

const user = computed(() => page.props.auth?.user || { name: 'Mas Dwi', role: 'manager_kandang' });
const isManager = computed(() => user.value.role === 'manager_kandang');

const milkProgressPercent = computed(() => {
    const target = Number(props.kpi.milkTarget || 35);
    const total = Number(props.kpi.milkTodayTotal || 0);
    return Math.min(100, Math.round((total / target) * 100));
});

const feedProgressPercent = computed(() => {
    const std = Number(props.kpi.ampasTahuWeeklyStandard || 15);
    const bags = Number(props.kpi.ampasTahuBags || 0);
    return Math.min(100, Math.round((bags / std) * 100));
});

// [CTRL+F ANCHOR] CONFIG-WHATSAPP-SUPPLIER-URL
function normalizeWhatsappNumber(rawPhone) {
    const digits = String(rawPhone || '').replace(/\D/g, '');
    if (!digits) {
        return '62895806523737';
    }
    if (digits.startsWith('0')) {
        return '62' + digits.slice(1);
    }
    if (digits.startsWith('62')) {
        return digits;
    }
    return '62' + digits;
}

const whatsappSupplierUrl = computed(() => {
    const waNumber = normalizeWhatsappNumber(
        page.props.farmMeta?.supplierAmpasTahuWa || '62895806523737'
    );
    const message = encodeURIComponent(
        'Halo Pak, saya Dwi dari Peternakan Goate Farm Cirebon. Stok ampas tahu di kandang kami saat ini tersisa kritis (< 3 karung). Mohon info jadwal pengiriman kloter ampas tahu berikutnya ke kandang. Terima kasih.'
    );
    return `https://wa.me/${waNumber}?text=${message}`;
});

function breedBarColor(breed) {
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
</script>

<template>
    <Head :title="t('nav.dashboard')" />

    <AppLayout :page-title="t('nav.dashboard')">
        <!-- [CTRL+F ANCHOR] BENTO-DASHBOARD-ROOT -->
        <div class="w-full space-y-5">
            <!-- [CTRL+F ANCHOR] BENTO-HEADER-GREETING (Responsive Mobile-First Header & Full-Width Action Buttons) -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5 md:flex-row md:items-center md:p-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full bg-emerald-500" />
                        <span>{{ t('dashboard.dateLabel') }} &bull; {{ kpi.latestMilkDate }}</span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                        {{ t('dashboard.welcome', { name: user.name }) }}
                    </h2>
                    <p class="max-w-2xl text-xs font-medium leading-relaxed text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ isManager ? t('dashboard.subtitleManager') : t('dashboard.subtitleOwner') }}
                    </p>
                </div>

                <div class="flex w-full flex-col gap-2.5 sm:w-auto sm:flex-row md:shrink-0">
                    <Link
                        href="/susu"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-4 text-xs font-semibold text-white transition-colors hover:bg-forest-500 dark:bg-emerald-600 dark:hover:bg-emerald-500 sm:w-auto sm:text-sm"
                    >
                        <Milk class="h-4 w-4 shrink-0" />
                        <span>{{ t('dashboard.quickActionMilk') }}</span>
                    </Link>
                    <Link
                        v-if="isManager"
                        href="/ternak/create"
                        class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-slate-600 sm:w-auto sm:text-sm"
                    >
                        <ClipboardPlus class="h-4 w-4 shrink-0" />
                        <span>{{ t('dashboard.quickActionMutasi') }}</span>
                    </Link>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-ALERT-PAKAN-DARURAT (Bab 6 Aturan 2 MPD v2) -->
            <section
                v-if="kpi.isFeedCritical"
                class="rounded-xl border border-red-300 bg-red-50 p-4 dark:border-red-500/40 dark:bg-red-950/20 sm:p-5"
                role="alert"
            >
                <div class="flex flex-col gap-3.5 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                    <div class="flex min-w-0 flex-1 items-start gap-3">
                        <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-red-600 dark:text-red-400" />
                        <div class="min-w-0 flex-1 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-sm font-bold text-red-900 dark:text-red-300">
                                    {{ t('dashboard.alertFeedTitle') }}
                                </h3>
                                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                    <span class="h-1.5 w-1.5 rounded-full bg-red-500" />
                                    {{ t('dashboard.kpi.statusCritical') }}
                                </span>
                            </div>
                            <p class="break-words text-xs font-medium leading-relaxed text-red-800 dark:text-slate-300">
                                {{ t('dashboard.alertFeedBody', { bags: kpi.ampasTahuBags }) }}
                            </p>
                        </div>
                    </div>

                    <a
                        :href="whatsappSupplierUrl"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-[44px] w-full shrink-0 items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-center text-xs font-semibold text-white transition-colors hover:bg-red-700 sm:w-auto sm:text-sm"
                    >
                        <MessageCircle class="h-4 w-4 shrink-0" />
                        <span>{{ t('dashboard.alertFeedWhatsapp') }}</span>
                    </a>
                </div>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-4-KPI-ROW & RESPONSIVE-KPI-GRID (1-col Mobile -> 2-col sm/md -> 4-col lg/xl) -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
                <!-- KPI 1: Populasi Aktif -->
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.activePopulation') }}
                        </p>
                        <span class="h-2 w-2 rounded-full bg-emerald-500" />
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ kpi.activePopulation }}
                        </span>
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.unitHead') }}
                        </span>
                    </div>
                    <p class="mt-3 flex items-center gap-1.5 text-xs font-medium text-amber-600 dark:text-amber-400">
                        <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-amberGold-500" />
                        <span class="truncate">{{ t('dashboard.kpi.activePopulationSub', { superior: kpi.superiorCount }) }}</span>
                    </p>
                </article>

                <!-- KPI 2: Susu Hari Ini -->
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.milkToday') }}
                        </p>
                        <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            {{ milkProgressPercent }}%
                        </span>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ kpi.milkTodayTotal.toFixed(1) }}
                        </span>
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                            L
                        </span>
                    </div>
                    <div class="mt-3 space-y-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{
                                t('dashboard.kpi.milkTodaySub', {
                                    morning: kpi.milkTodayMorning.toFixed(1),
                                    afternoon: kpi.milkTodayAfternoon.toFixed(1),
                                })
                            }}
                        </p>
                        <div class="h-1 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div
                                class="h-full rounded-full bg-emerald-500 transition-all duration-500"
                                :style="{ width: milkProgressPercent + '%' }"
                            />
                        </div>
                    </div>
                </article>

                <!-- KPI 3: Ternak Sakit -->
                <article class="flex flex-col justify-between rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.sickGoats') }}
                        </p>
                        <Link
                            href="/kesehatan"
                            class="text-slate-400 transition hover:text-emerald-400"
                            :aria-label="t('dashboard.medicalWatch.openMedical')"
                        >
                            <ArrowUpRight class="h-4 w-4" />
                        </Link>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ kpi.sickCount }}
                        </span>
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.unitHead') }}
                        </span>
                    </div>
                    <p class="mt-3 flex items-center gap-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span
                            :class="[
                                'h-1.5 w-1.5 shrink-0 rounded-full',
                                kpi.quarantinedCount > 0 ? 'bg-amber-500' : 'bg-emerald-500',
                            ]"
                        />
                        <span class="truncate">{{ t('dashboard.kpi.sickGoatsSub', { quarantined: kpi.quarantinedCount }) }}</span>
                    </p>
                </article>

                <!-- KPI 4: Sisa Ampas Tahu -->
                <article
                    :class="[
                        'flex flex-col justify-between rounded-xl border p-5',
                        kpi.isFeedCritical
                            ? 'border-red-300 bg-white dark:border-red-500/40 dark:bg-[#111827]'
                            : 'border-slate-200 bg-white dark:border-slate-800/80 dark:bg-[#111827]',
                    ]"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.feedRemaining') }}
                        </p>
                        <span
                            :class="[
                                'inline-flex items-center gap-1.5 text-[11px] font-semibold',
                                kpi.isFeedCritical
                                    ? 'text-red-600 dark:text-red-400'
                                    : 'text-emerald-600 dark:text-emerald-400',
                            ]"
                        >
                            <span
                                :class="[
                                    'h-1.5 w-1.5 rounded-full',
                                    kpi.isFeedCritical ? 'bg-red-500' : 'bg-emerald-500',
                                ]"
                            />
                            {{ kpi.isFeedCritical ? t('dashboard.kpi.statusCritical') : t('dashboard.kpi.statusSafe') }}
                        </span>
                    </div>
                    <div class="mt-3 flex items-baseline gap-1.5">
                        <span class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ kpi.ampasTahuBags }}/{{ kpi.ampasTahuWeeklyStandard }}
                        </span>
                        <span class="text-sm font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.unitBags') }}
                        </span>
                    </div>
                    <div class="mt-3 space-y-2">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.kpi.feedRemainingSub') }}
                        </p>
                        <div class="h-1 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div
                                :class="[
                                    'h-full rounded-full transition-all duration-500',
                                    kpi.isFeedCritical ? 'bg-red-500' : 'bg-emerald-500',
                                ]"
                                :style="{ width: feedProgressPercent + '%' }"
                            />
                        </div>
                    </div>
                </article>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-MIDDLE-3-COL (1-col Mobile -> 2-col md -> 3-col lg/xl) -->
            <section class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                <!-- Bento Module A: Komposisi 4 Ras -->
                <article class="flex flex-col rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ t('dashboard.breedBreakdown.title') }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ t('dashboard.breedBreakdown.subtitle', { total: kpi.activePopulation }) }}
                            </p>
                        </div>
                        <Link
                            href="/ternak"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-forest-700 hover:underline dark:text-emerald-400"
                        >
                            <span>{{ t('nav.ternak').split(' ')[0] }}</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div class="flex-1 space-y-4">
                        <div v-for="item in breedBreakdown" :key="item.breed" class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2 text-xs">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="font-semibold text-slate-900 dark:text-white">{{ item.breed }}</span>
                                    <span
                                        v-if="item.superiorCount > 0"
                                        class="text-[11px] font-medium text-amber-600 dark:text-amber-400"
                                    >
                                        &bull; {{ item.superiorCount }} ⭐
                                    </span>
                                    <span
                                        v-else-if="item.breed === 'Pigmi'"
                                        class="text-[11px] font-medium text-sky-600 dark:text-sky-400"
                                    >
                                        &bull; {{ t('dashboard.breedBreakdown.mascotTag') }}
                                    </span>
                                </div>
                                <span class="shrink-0 font-semibold text-slate-700 dark:text-slate-200">
                                    {{ item.count }}
                                    <span class="font-normal text-slate-400">({{ item.percentage }}%)</span>
                                </span>
                            </div>
                            <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                <div
                                    :class="['h-full rounded-full transition-all duration-500', breedBarColor(item.breed)]"
                                    :style="{ width: Math.max(4, item.percentage) + '%' }"
                                />
                            </div>
                        </div>
                    </div>
                </article>

                <!-- Bento Module B: Pantauan Karantina & Rekam Medis Aktif -->
                <article class="flex flex-col rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ t('dashboard.medicalWatch.title') }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ t('dashboard.medicalWatch.subtitle') }}
                            </p>
                        </div>
                        <Link
                            href="/kesehatan"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-forest-700 hover:underline dark:text-emerald-400"
                        >
                            <span>{{ t('nav.kesehatan').split(' ')[0] }}</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <div v-if="activeMedical.length === 0" class="py-6 text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ t('dashboard.medicalWatch.empty') }}
                    </div>
                    <ul v-else class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <li
                            v-for="med in activeMedical"
                            :key="med.id"
                            class="py-3 first:pt-0 last:pb-0"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex min-w-0 items-center gap-2">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-amber-500" />
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ med.tag_number }} &bull; {{ med.goat_name }}
                                    </p>
                                </div>
                                <span class="shrink-0 text-[11px] font-semibold text-amber-600 uppercase dark:text-amber-400">
                                    {{ med.diagnosis_category }}
                                </span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                {{ med.treatment_notes }}
                            </p>
                            <p class="mt-1 text-[11px] text-slate-400 dark:text-slate-500">
                                {{ med.record_date }}
                            </p>
                        </li>
                    </ul>
                </article>

                <!-- Bento Module C: Checklist Jadwal Rutin -->
                <article class="flex flex-col rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ t('dashboard.checklist.title') }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ t('dashboard.checklist.subtitle') }}
                            </p>
                        </div>
                        <Link
                            href="/jadwal"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-forest-700 hover:underline dark:text-emerald-400"
                        >
                            <span>{{ t('dashboard.checklist.viewAll') }}</span>
                            <ArrowUpRight class="h-3.5 w-3.5" />
                        </Link>
                    </div>

                    <ul class="divide-y divide-slate-100 dark:divide-slate-800/80">
                        <li
                            v-for="task in schedules"
                            :key="task.id"
                            class="flex items-start gap-2.5 py-2.5 first:pt-0 last:pb-0"
                        >
                            <CheckCircle2
                                v-if="task.is_completed"
                                class="mt-0.5 h-4 w-4 shrink-0 text-emerald-500"
                            />
                            <Clock
                                v-else
                                class="mt-0.5 h-4 w-4 shrink-0 text-amberGold-500"
                            />
                            <div class="min-w-0 flex-1">
                                <p
                                    :class="[
                                        'text-xs font-semibold leading-snug',
                                        task.is_completed
                                            ? 'text-slate-400 line-through dark:text-slate-500'
                                            : 'text-slate-900 dark:text-slate-100',
                                    ]"
                                >
                                    {{ task.activity_name }}
                                </p>
                                <p class="mt-0.5 text-[11px] font-medium text-slate-400 dark:text-slate-500">
                                    {{ task.target_date }} &bull; {{ task.recurrence }}
                                </p>
                            </div>
                        </li>
                    </ul>
                </article>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-TABLE-MILK-HISTORY (Single-layer Bento table, horizontal swipe Bab 3.3) -->
            <section class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                            {{ t('dashboard.milkTrend.title') }}
                        </h3>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ t('dashboard.milkTrend.subtitle') }}
                        </p>
                    </div>
                    <Link
                        href="/susu"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-forest-700 hover:underline dark:text-emerald-400"
                    >
                        <span>{{ t('nav.susu') }}</span>
                        <ArrowUpRight class="h-3.5 w-3.5" />
                    </Link>
                </div>

                <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-DASHBOARD-TABLE -->
                <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-[640px] w-full text-start text-sm">
                        <thead>
                            <tr class="border-b border-slate-200 text-[11px] font-semibold tracking-wider text-slate-500 uppercase dark:border-slate-800/80 dark:text-slate-400">
                                <th class="px-3 py-2.5 text-start">{{ t('dashboard.milkTrend.colDate') }}</th>
                                <th class="px-3 py-2.5 text-end">{{ t('dashboard.milkTrend.colMorning') }}</th>
                                <th class="px-3 py-2.5 text-end">{{ t('dashboard.milkTrend.colAfternoon') }}</th>
                                <th class="px-3 py-2.5 text-end">{{ t('dashboard.milkTrend.colTotal') }}</th>
                                <th class="px-3 py-2.5 text-end">{{ t('dashboard.milkTrend.colFeed') }}</th>
                                <th class="px-3 py-2.5 text-end">{{ t('dashboard.milkTrend.colStatus') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <tr
                                v-for="row in milkHistory"
                                :key="row.id"
                                class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-800/40"
                            >
                                <td class="px-3 py-3 font-semibold text-slate-900 dark:text-white">
                                    {{ row.display_date }}
                                </td>
                                <td class="px-3 py-3 text-end text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ row.session_morning.toFixed(2) }} L
                                </td>
                                <td class="px-3 py-3 text-end text-xs font-medium text-slate-600 dark:text-slate-300">
                                    {{ row.session_afternoon.toFixed(2) }} L
                                </td>
                                <td class="px-3 py-3 text-end font-bold text-slate-900 dark:text-white">
                                    {{ row.total_liters.toFixed(2) }} L
                                </td>
                                <td class="px-3 py-3 text-end text-xs font-semibold text-slate-600 dark:text-slate-300">
                                    {{ row.ampas_tahu_bags }} {{ t('dashboard.kpi.unitBags') }}
                                </td>
                                <td class="px-3 py-3 text-end">
                                    <span
                                        :class="[
                                            'inline-flex items-center gap-1.5 text-xs font-semibold',
                                            row.is_critical
                                                ? 'text-red-600 dark:text-red-400'
                                                : 'text-emerald-600 dark:text-emerald-400',
                                        ]"
                                    >
                                        <span
                                            :class="[
                                                'h-1.5 w-1.5 rounded-full',
                                                row.is_critical ? 'bg-red-500' : 'bg-emerald-500',
                                            ]"
                                        />
                                        {{ row.is_critical ? t('dashboard.milkTrend.statusWarning') : t('dashboard.milkTrend.statusNormal') }}
                                    </span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
