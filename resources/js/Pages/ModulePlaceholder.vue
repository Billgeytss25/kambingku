<!--
  [PAGE-DESCRIPTION] Halaman kerangka rute Sprint 1 untuk modul navigasi 8 halaman (Bab 5.0 MPD v2) yang akan diisi fitur interaktif lengkap pada Sprint 2 & Sprint 3.
  [CTRL+F ANCHOR] PAGE-MODULE-PLACEHOLDER
  [IMAGE-PLACEHOLDER] Aset logo KambingKu & lencana mitra Goate Farm (/images/partners/logo_goate.jpeg) dimuat melalui AppLayout.vue.
-->

<script setup>
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import AppLayout from '@/Layouts/AppLayout.vue';
import { ArrowLeft, Layers, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    moduleKey: {
        type: String,
        required: true,
    },
    routePath: {
        type: String,
        required: true,
    },
    accessNote: {
        type: String,
        default: '',
    },
    summary: {
        type: String,
        default: '',
    },
    recordCount: {
        type: Number,
        default: null,
    },
});

const { t } = useI18n();
</script>

<template>
    <Head :title="t(`nav.${moduleKey}`)" />

    <AppLayout :page-title="t(`nav.${moduleKey}`)">
        <div class="mx-auto max-w-3xl">
            <div class="rounded-3xl border border-forest-100 bg-white p-6 shadow-sm dark:border-slate-700/80 dark:bg-charcoal-800 sm:p-8">
                <div class="inline-flex items-center gap-2 rounded-full bg-amberGold-500/15 px-3.5 py-1.5 text-xs font-bold text-amber-800 dark:text-amber-300">
                    <Layers class="h-4 w-4 text-amberGold-500" />
                    <span>{{ t('placeholder.badge') }}</span>
                </div>

                <h2 class="mt-4 text-2xl font-extrabold text-slate-900 dark:text-white">
                    {{ t(`nav.${moduleKey}`) }}
                </h2>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="rounded-lg bg-forest-100 px-2.5 py-1 font-mono text-forest-700 dark:bg-forest-900/70 dark:text-emerald-300">
                        {{ routePath }}
                    </span>
                    <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-1 text-slate-700 dark:bg-charcoal-900 dark:text-slate-300">
                        <ShieldCheck class="h-3.5 w-3.5 text-forest-500" />
                        {{ accessNote }}
                    </span>
                    <span
                        v-if="recordCount !== null"
                        class="rounded-lg bg-amberGold-500/15 px-2.5 py-1 text-amber-800 dark:text-amber-300"
                    >
                        {{ recordCount }} data aktif di MySQL
                    </span>
                </div>

                <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    {{ summary }}
                </p>

                <p class="mt-3 rounded-2xl bg-forest-50 p-4 text-xs leading-relaxed text-forest-900 dark:bg-charcoal-900 dark:text-emerald-200">
                    {{ t('placeholder.nextSprintNote') }}
                </p>

                <div class="mt-6">
                    <Link
                        href="/dashboard"
                        class="inline-flex h-12 items-center gap-2 rounded-xl bg-forest-700 px-5 text-sm font-bold text-white shadow-sm transition hover:bg-forest-500"
                    >
                        <ArrowLeft class="h-4 w-4" />
                        <span>{{ t('placeholder.backToDashboard') }}</span>
                    </Link>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
