<!--
  [PAGE-DESCRIPTION] Halaman 8 (/jadwal): Kalender & Jadwal Rutin Kandang dalam gaya Bento Grid Modular Minimalist — Checklist Interaktif Perawatan Fisik Rutin (Mandi 1x/minggu, Potong Kuku 1x/bulan, Cukur Bulu tiap 2 bulan, Sanitasi 2-3x/minggu), Pengingat Otomatis Siklus Koloni Kawin (~150 hari masa bunting), Kalender Bulanan Ringkas, dan Form Tambah Agenda Kustom.
  [CTRL+F ANCHOR] PAGE-JADWAL-KALENDER-RUTIN
  [IMAGE-PLACEHOLDER] Menggunakan ikon SVG Lucide ringan untuk setiap kategori agenda perawatan fisik & siklus koloni.
-->

<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import {
    CalendarDays,
    CheckCircle2,
    Circle,
    GitBranch,
    Plus,
    Scissors,
    ShowerHead,
    Sparkles,
    SprayCan,
    Trash2,
} from 'lucide-vue-next';

const props = defineProps({
    schedules: {
        type: Array,
        default: () => [],
    },
    stats: {
        type: Object,
        required: true,
    },
    calendar: {
        type: Object,
        required: true,
    },
    routineTemplates: {
        type: Array,
        default: () => [],
    },
});

const { t } = useI18n();

const activeFilter = ref('all'); // all | today | koloni_kawin | pending | completed
const selectedCalendarDate = ref(null);
const togglingId = ref(null);

// [CTRL+F ANCHOR] FORM-TAMBAH-JADWAL-STATE
const form = useForm({
    activity_name: '',
    category: 'kustom',
    target_date: props.calendar.todayDate,
    recurrence: 'insidental',
    notes: '',
});

const schedulesByDate = computed(() => {
    const map = {};
    for (const item of props.schedules) {
        if (!map[item.target_date]) {
            map[item.target_date] = [];
        }
        map[item.target_date].push(item);
    }
    return map;
});

const calendarCells = computed(() => {
    const cells = [];
    for (let i = 0; i < props.calendar.startOffset; i++) {
        cells.push({ empty: true, key: `empty-${i}` });
    }
    const yyyy = props.calendar.year;
    const mm = String(props.calendar.month).padStart(2, '0');
    for (let day = 1; day <= props.calendar.daysInMonth; day++) {
        const dd = String(day).padStart(2, '0');
        const dateStr = `${yyyy}-${mm}-${dd}`;
        const items = schedulesByDate.value[dateStr] || [];
        cells.push({
            empty: false,
            key: dateStr,
            day,
            dateStr,
            isToday: dateStr === props.calendar.todayDate,
            count: items.length,
            hasKoloni: items.some((i) => i.category === 'koloni_kawin'),
            hasPending: items.some((i) => !i.is_completed),
        });
    }
    return cells;
});

const filteredSchedules = computed(() => {
    return props.schedules.filter((item) => {
        if (selectedCalendarDate.value && item.target_date !== selectedCalendarDate.value) {
            return false;
        }
        if (activeFilter.value === 'today') return item.is_today;
        if (activeFilter.value === 'koloni_kawin') return item.category === 'koloni_kawin';
        if (activeFilter.value === 'pending') return !item.is_completed;
        if (activeFilter.value === 'completed') return item.is_completed;
        return true;
    });
});

function toggleSchedule(item) {
    togglingId.value = item.id;
    router.patch(
        `/jadwal/${item.id}/toggle`,
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingId.value = null;
            },
        }
    );
}

function deleteSchedule(item) {
    router.delete(`/jadwal/${item.id}`, {
        preserveScroll: true,
    });
}

function applyRoutineTemplate(tpl) {
    form.activity_name = tpl.activity_name;
    form.category = tpl.category;
    form.recurrence = tpl.recurrence;
    form.notes = tpl.notes;
    form.target_date = props.calendar.todayDate;
}

function submitSchedule() {
    form.post('/jadwal', {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('activity_name', 'notes');
            form.category = 'kustom';
            form.recurrence = 'insidental';
        },
    });
}

function selectCalendarDay(dateStr) {
    selectedCalendarDate.value = selectedCalendarDate.value === dateStr ? null : dateStr;
}

function categoryIcon(category) {
    switch (category) {
        case 'mandi':
            return ShowerHead;
        case 'kuku':
        case 'cukur':
            return Scissors;
        case 'sanitasi':
            return SprayCan;
        case 'koloni_kawin':
            return GitBranch;
        default:
            return Sparkles;
    }
}

// [CTRL+F ANCHOR] I18N-JADWAL-CATEGORY-META
function categoryMeta(category) {
    switch (category) {
        case 'mandi':
            return { label: t('jadwal.catBath'), color: 'text-sky-600 dark:text-sky-400', dot: 'bg-sky-400' };
        case 'kuku':
            return { label: t('jadwal.catHoof'), color: 'text-amber-600 dark:text-amber-400', dot: 'bg-amber-400' };
        case 'cukur':
            return { label: t('jadwal.catShear'), color: 'text-teal-600 dark:text-teal-400', dot: 'bg-teal-400' };
        case 'sanitasi':
            return { label: t('jadwal.catSanitation'), color: 'text-emerald-600 dark:text-emerald-400', dot: 'bg-emerald-500' };
        case 'koloni_kawin':
            return { label: t('jadwal.catBreeding'), color: 'text-amber-600 dark:text-amber-400', dot: 'bg-amberGold-500' };
        default:
            return { label: t('jadwal.catCustom'), color: 'text-slate-500 dark:text-slate-400', dot: 'bg-slate-400' };
    }
}

const filterTabs = computed(() => [
    { key: 'all', label: t('jadwal.tabAll') },
    { key: 'today', label: t('jadwal.tabToday') },
    { key: 'koloni_kawin', label: t('jadwal.tabBreeding') },
    { key: 'pending', label: t('jadwal.tabPending') },
    { key: 'completed', label: t('jadwal.tabCompleted') },
]);
</script>

<template>
    <Head :title="t('nav.jadwal')" />

    <AppLayout :page-title="t('nav.jadwal')">
        <!-- [CTRL+F ANCHOR] BENTO-JADWAL-ROOT -->
        <div class="w-full space-y-5">
            <!-- [CTRL+F ANCHOR] I18N-JADWAL-HEADER -->
            <section class="flex flex-col justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827] sm:p-5 md:flex-row md:items-center md:p-6">
                <div class="space-y-1">
                    <div class="flex items-center gap-2 text-xs font-medium text-slate-500 dark:text-slate-400">
                        <span class="h-2 w-2 rounded-full bg-emerald-500" />
                        <span>{{ $t('jadwal.headerBadge') }}</span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-2xl">
                        {{ $t('jadwal.headerTitle') }}
                    </h2>
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400 sm:text-sm">
                        {{ $t('jadwal.headerSubtitle') }}
                    </p>
                </div>

                <!-- [CTRL+F ANCHOR] MOBILE-FULLWIDTH-JADWAL-CTA -->
                <Link
                    href="/ternak/create"
                    class="inline-flex min-h-[44px] w-full shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-700 transition-colors hover:border-emerald-500/50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:w-auto sm:text-sm"
                >
                    <GitBranch class="h-4 w-4 shrink-0 text-amberGold-500" />
                    <span>{{ $t('jadwal.recordBirthBtn') }}</span>
                </Link>
            </section>

            <!-- [CTRL+F ANCHOR] BENTO-JADWAL-STATS & RESPONSIVE-JADWAL-KPI-GRID -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('jadwal.kpiToday') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.today }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-emerald-600 dark:text-emerald-400">{{ $t('jadwal.kpiTodaySub') }}</p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('jadwal.kpiPending') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.pending }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">{{ $t('jadwal.kpiPendingSub') }}</p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('jadwal.kpiCompleted') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.completed }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('jadwal.kpiCompletedSub', { total: stats.total }) }}</p>
                </article>

                <article class="rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800/80 dark:bg-[#111827]">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $t('jadwal.kpiBreeding') }}</p>
                    <p class="mt-2 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">
                        {{ stats.breedingCycle }}
                    </p>
                    <p class="mt-1 text-xs font-medium text-amber-600 dark:text-amber-400">{{ $t('jadwal.kpiBreedingSub') }}</p>
                </article>
            </section>

            <!-- 4 Standard Physical Care Routine Presets (1-Tap Quick Fill) -->
            <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-2 lg:grid-cols-4 xl:grid-cols-4">
                <button
                    v-for="tpl in routineTemplates"
                    :key="tpl.category"
                    type="button"
                    class="flex items-start gap-3 rounded-xl border border-slate-200 bg-white p-4 text-start transition-colors hover:border-emerald-500/50 dark:border-slate-800/80 dark:bg-[#111827] dark:hover:border-emerald-500/40"
                    @click="applyRoutineTemplate(tpl)"
                >
                    <component
                        :is="categoryIcon(tpl.category)"
                        class="mt-0.5 h-5 w-5 shrink-0 text-emerald-500"
                    />
                    <div class="min-w-0">
                        <p class="text-xs font-bold text-slate-900 dark:text-white">
                            {{ tpl.activity_name }}
                        </p>
                        <p class="mt-0.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                            {{ tpl.schedule_note }}
                        </p>
                        <p class="mt-1 line-clamp-2 text-[11px] text-slate-500 dark:text-slate-400">
                            {{ tpl.notes }}
                        </p>
                    </div>
                </button>
            </section>

            <!-- Main Bento Workspace: Checklist (Left 7 cols) + Monthly Calendar & Custom Form (Right 5 cols) -->
            <section class="grid grid-cols-1 gap-4 lg:grid-cols-12">
                <!-- [CTRL+F ANCHOR] BENTO-CHECKLIST-JADWAL-RUTIN (Modul Bento 1) -->
                <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827] lg:col-span-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $t('jadwal.checklistTitle', { count: filteredSchedules.length }) }}
                            </h3>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                                {{ $t('jadwal.checklistSubtitle') }}
                            </p>
                        </div>

                        <button
                            v-if="selectedCalendarDate"
                            type="button"
                            class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400"
                            @click="selectedCalendarDate = null"
                        >
                            {{ $t('jadwal.filterDateBadge', { date: selectedCalendarDate }) }}
                        </button>
                    </div>

                    <!-- Filter Tabs -->
                    <div class="mb-4 flex flex-wrap gap-1.5 border-b border-slate-100 pb-3 dark:border-slate-800/80">
                        <button
                            v-for="tab in filterTabs"
                            :key="tab.key"
                            type="button"
                            :class="[
                                'h-8 rounded-lg px-3 text-xs font-semibold transition-colors',
                                activeFilter === tab.key
                                    ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                    : 'text-slate-500 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800/50',
                            ]"
                            @click="activeFilter = tab.key"
                        >
                            {{ tab.label }}
                        </button>
                    </div>

                    <div
                        v-if="filteredSchedules.length === 0"
                        class="py-8 text-center text-xs font-medium text-slate-500 dark:text-slate-400"
                    >
                        {{ $t('jadwal.emptyList') }}
                    </div>

                    <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-JADWAL-LIST -->
                    <div v-else class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800 p-3 sm:p-4">
                        <ul class="divide-y divide-slate-100 dark:divide-slate-800/80">
                            <li
                                v-for="item in filteredSchedules"
                                :key="item.id"
                                class="flex items-start justify-between gap-3 py-3.5 first:pt-0 last:pb-0"
                            >
                                <div class="flex min-w-0 flex-1 items-start gap-2.5 sm:gap-3">
                                    <!-- Thumb-Friendly Interactive Checkbox Button (min 44px) -->
                                    <button
                                        type="button"
                                        :disabled="togglingId === item.id"
                                        class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-slate-100 hover:text-emerald-500 dark:hover:bg-slate-800"
                                        :aria-label="`Tandai ${item.activity_name}`"
                                        @click="toggleSchedule(item)"
                                    >
                                        <CheckCircle2 v-if="item.is_completed" class="h-5 w-5 text-emerald-500" />
                                        <Circle v-else class="h-5 w-5 text-slate-400 dark:text-slate-500" />
                                    </button>

                                    <div class="min-w-0 flex-1 pt-1">
                                        <p
                                            :class="[
                                                'text-sm font-semibold leading-snug',
                                                item.is_completed
                                                    ? 'text-slate-400 line-through dark:text-slate-500'
                                                    : 'text-slate-900 dark:text-white',
                                            ]"
                                        >
                                            {{ item.activity_name }}
                                        </p>

                                        <p v-if="item.notes" class="mt-0.5 text-xs leading-relaxed text-slate-500 dark:text-slate-400">
                                            {{ item.notes }}
                                        </p>

                                        <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                                            <span
                                                :class="[
                                                    item.is_overdue
                                                        ? 'text-red-500'
                                                        : item.is_today
                                                            ? 'text-emerald-600 dark:text-emerald-400'
                                                            : 'text-slate-400',
                                                ]"
                                            >
                                                {{ item.display_date }}{{ item.is_today ? ` ${$t('jadwal.todayTag')}` : '' }}
                                            </span>
                                            <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                                            <span :class="['inline-flex items-center gap-1', categoryMeta(item.category).color]">
                                                <span :class="['h-1.5 w-1.5 rounded-full', categoryMeta(item.category).dot]" />
                                                {{ categoryMeta(item.category).label }}
                                            </span>
                                            <span class="text-slate-300 dark:text-slate-700">&bull;</span>
                                            <span class="text-slate-400 uppercase">{{ item.recurrence }}</span>
                                            <Link
                                                v-if="item.kambing_id && item.kambing_label"
                                                :href="`/ternak/${item.kambing_id}`"
                                                class="text-emerald-600 hover:underline dark:text-emerald-400"
                                            >
                                                &bull; {{ item.kambing_label }}
                                            </Link>
                                        </div>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-slate-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-950/50 dark:hover:text-red-400"
                                    :title="$t('jadwal.deleteTooltip')"
                                    @click="deleteSchedule(item)"
                                >
                                    <Trash2 class="h-4 w-4" />
                                </button>
                            </li>
                        </ul>
                    </div>
                </article>

                <!-- Right Column: Monthly Calendar + Add Custom Schedule Form -->
                <div class="space-y-4 lg:col-span-5">
                    <!-- [CTRL+F ANCHOR] BENTO-KALENDER-BULANAN (Modul Bento 2) -->
                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                        <div class="mb-4 flex items-center justify-between">
                            <div class="flex items-center gap-2">
                                <CalendarDays class="h-4 w-4 text-emerald-500" />
                                <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                    {{ $t('jadwal.calendarTitle', { month: calendar.monthLabel }) }}
                                </h3>
                            </div>
                            <span class="text-[11px] font-medium text-slate-400">{{ $t('jadwal.calendarHint') }}</span>
                        </div>

                        <!-- [CTRL+F ANCHOR] OVERFLOW-GUARD-JADWAL-CALENDAR -->
                        <div class="overflow-x-auto w-full rounded-2xl border border-slate-200 dark:border-slate-800 p-2.5 sm:p-3">
                            <div class="min-w-[260px]">
                                <div class="grid grid-cols-7 gap-1 text-center text-[11px] font-semibold text-slate-400">
                                    <span v-for="idx in 7" :key="idx">{{ $t(`jadwal.weekdays.${idx - 1}`) }}</span>
                                </div>

                                <div class="mt-2 grid grid-cols-7 gap-1">
                                    <template v-for="cell in calendarCells" :key="cell.key">
                                        <div v-if="cell.empty" class="h-10" />
                                        <button
                                            v-else
                                            type="button"
                                            :class="[
                                                'relative flex h-10 flex-col items-center justify-center rounded-lg text-xs font-semibold transition-colors',
                                                selectedCalendarDate === cell.dateStr
                                                    ? 'bg-emerald-600 text-white'
                                                    : cell.isToday
                                                        ? 'border border-emerald-500 text-emerald-600 dark:text-emerald-400'
                                                        : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800',
                                            ]"
                                            @click="selectCalendarDay(cell.dateStr)"
                                        >
                                            <span>{{ cell.day }}</span>
                                            <span v-if="cell.count > 0" class="mt-0.5 flex items-center gap-0.5">
                                                <span
                                                    :class="[
                                                        'h-1.5 w-1.5 rounded-full',
                                                        selectedCalendarDate === cell.dateStr
                                                            ? 'bg-white'
                                                            : cell.hasKoloni
                                                                ? 'bg-amberGold-500'
                                                                : 'bg-emerald-500',
                                                    ]"
                                                />
                                            </span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </article>

                    <!-- [CTRL+F ANCHOR] FORM-TAMBAH-JADWAL-KUSTOM (Modul Bento 3) -->
                    <article class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800/80 dark:bg-[#111827]">
                        <div class="mb-4 flex items-center gap-2">
                            <Plus class="h-4 w-4 text-emerald-500" />
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">
                                {{ $t('jadwal.addFormTitle') }}
                            </h3>
                        </div>

                        <form class="space-y-3.5" @submit.prevent="submitSchedule">
                            <!-- [CTRL+F ANCHOR] DARK-MODE-JADWAL-FORM-INPUTS -->
                            <div>
                                <label for="sched-name" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('jadwal.agendaNameLabel') }}
                                </label>
                                <input
                                    id="sched-name"
                                    v-model="form.activity_name"
                                    type="text"
                                    required
                                    :placeholder="$t('jadwal.agendaNamePlaceholder')"
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                                <p v-if="form.errors.activity_name" class="mt-1 text-xs text-red-500">
                                    {{ form.errors.activity_name }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label for="sched-cat" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('jadwal.categoryLabel') }}
                                    </label>
                                    <select
                                        id="sched-cat"
                                        v-model="form.category"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                    >
                                        <option value="kustom" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.catCustom') }}</option>
                                        <option value="mandi" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">🚿 {{ $t('jadwal.catBath') }}</option>
                                        <option value="kuku" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">✂️ {{ $t('jadwal.catHoof') }}</option>
                                        <option value="cukur" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">🪒 {{ $t('jadwal.catShear') }}</option>
                                        <option value="sanitasi" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">🧹 {{ $t('jadwal.catSanitation') }}</option>
                                        <option value="koloni_kawin" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.catBreeding') }}</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="sched-rec" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                        {{ $t('jadwal.recurrenceLabel') }}
                                    </label>
                                    <select
                                        id="sched-rec"
                                        v-model="form.recurrence"
                                        class="h-11 w-full rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                    >
                                        <option value="insidental" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.recIncidental') }}</option>
                                        <option value="harian" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.recDaily') }}</option>
                                        <option value="mingguan" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.recWeekly') }}</option>
                                        <option value="bulanan" class="bg-white text-slate-900 dark:bg-[#111827] dark:text-slate-200">{{ $t('jadwal.recMonthly') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="sched-date" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('jadwal.targetDateLabel') }}
                                </label>
                                <input
                                    id="sched-date"
                                    v-model="form.target_date"
                                    type="date"
                                    required
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:[color-scheme:dark]"
                                />
                            </div>

                            <div>
                                <label for="sched-notes" class="mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300">
                                    {{ $t('common.notesOptional') }}
                                </label>
                                <input
                                    id="sched-notes"
                                    v-model="form.notes"
                                    type="text"
                                    maxlength="255"
                                    :placeholder="$t('jadwal.notesPlaceholder')"
                                    class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                            </div>

                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-forest-700 px-4 text-xs font-bold text-white transition-colors hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                            >
                                <Plus class="h-4 w-4" />
                                <span>{{ form.processing ? $t('jadwal.addingBtn') : $t('jadwal.saveAgendaBtn') }}</span>
                            </button>
                        </form>
                    </article>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
