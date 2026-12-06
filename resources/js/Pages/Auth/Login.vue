<!--
  [PAGE-DESCRIPTION] Halaman 1 (/login): Autentikasi resmi KambingKu — Unified Single Card (banner hijau + form putih menyatu), logo transparan proporsional (h-10 md:h-12), header ringkas mobile (<1024px), switcher i18n 6 bahasa, dan Dark/Light Mode.
  [CTRL+F ANCHOR] PAGE-AUTH-LOGIN
  [IMAGE-PLACEHOLDER]
    - Logo Mode Terang Transparan: /images/logo/light-toggle.png
    - Logo Mode Gelap Transparan: /images/logo/dark-toggle-v2.png
    - Lencana Mitra Goate Farm: /images/partners/logo_goate.jpeg
-->

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { SUPPORTED_LOCALES, setAppLocale } from '@/i18n';
import {
    ChevronDown,
    Eye,
    EyeOff,
    Globe,
    Lock,
    Mail,
    Moon,
    ShieldCheck,
    Sparkles,
    Sun,
    UserCheck,
} from 'lucide-vue-next';

const { t, locale } = useI18n();

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const showPassword = ref(false);
const isDark = ref(false);
const langOpen = ref(false);
const googlePanelOpen = ref(false);

// [CTRL+F ANCHOR] GOOGLE-OAUTH-WHITELIST-FORM
const googleForm = useForm({
    google_email: '',
});

// [CTRL+F ANCHOR] SECRET-TESTER-DEMO-SWITCH
const clickCount = ref(0);
const showDemoBox = ref(false);
let clickResetTimer = null;

function handleSecretLogoClick() {
    if (clickResetTimer) {
        clearTimeout(clickResetTimer);
        clickResetTimer = null;
    }

    clickCount.value += 1;

    if (clickCount.value >= 3) {
        showDemoBox.value = !showDemoBox.value;
        clickCount.value = 0;
        return;
    }

    clickResetTimer = setTimeout(() => {
        clickCount.value = 0;
        clickResetTimer = null;
    }, 2000);
}

const activeLocaleObj = computed(() => {
    return SUPPORTED_LOCALES.find((item) => item.code === locale.value) || SUPPORTED_LOCALES[0];
});

function toggleDarkMode() {
    const nextDark = !isDark.value;
    isDark.value = nextDark;
    document.documentElement.classList.toggle('dark', nextDark);
    try {
        window.localStorage.setItem('kambingku_theme', nextDark ? 'dark' : 'light');
    } catch (e) {}
}

function selectLocale(code) {
    setAppLocale(code);
    langOpen.value = false;
}

// [CTRL+F ANCHOR] DEMO-QUICK-FILL-KAMBINGKU-2026
function fillDemo(email) {
    form.email = email;
    form.password = 'kambingku2026';
    form.clearErrors();
}

function submitLogin() {
    form.post('/login', {
        onFinish: () => form.reset('password'),
    });
}

function handleGoogleOAuth() {
    googlePanelOpen.value = !googlePanelOpen.value;
    googleForm.clearErrors();
}

function submitGoogleWhitelist() {
    googleForm.post('/login/google', {
        preserveScroll: true,
    });
}

function handleOutsideClick(event) {
    if (!event.target.closest('[data-login-lang]')) {
        langOpen.value = false;
    }
}

onMounted(() => {
    isDark.value = document.documentElement.classList.contains('dark');
    document.addEventListener('click', handleOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
    if (clickResetTimer) {
        clearTimeout(clickResetTimer);
        clickResetTimer = null;
    }
});
</script>

<template>
    <Head :title="t('auth.title')" />

    <!-- [CTRL+F ANCHOR] LOGIN-FULL-VIEWPORT-CENTER -->
    <div class="min-h-screen w-full flex flex-col items-center justify-center p-4 bg-slate-100 text-slate-800 transition-colors duration-200 dark:bg-[#0B0F17] dark:text-slate-100 sm:p-6">
        <div class="w-full max-w-5xl space-y-4">
            <!-- [CTRL+F ANCHOR] LOGIN-TOP-CONTROLS -->
            <header class="flex w-full items-center justify-between gap-3">
                <div
                    class="flex min-w-0 items-center py-1 select-none"
                    @click="handleSecretLogoClick"
                >
                    <!-- [IMAGE-PLACEHOLDER] Logo Mode Terang Transparan (/images/logo/light-toggle.png) & Mode Gelap (/images/logo/dark-toggle-v2.png) -->
                    <img
                        src="/images/logo/light-toggle.png"
                        alt="KambingKu Logo Light"
                        class="block h-10 w-auto max-w-[195px] object-contain dark:hidden sm:max-w-[225px] md:h-11"
                        draggable="false"
                    />
                    <img
                        src="/images/logo/dark-toggle-v2.png"
                        alt="KambingKu Logo Dark"
                        class="hidden h-10 w-auto max-w-[195px] object-contain dark:block sm:max-w-[225px] md:h-11"
                        draggable="false"
                    />
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <!-- Multi-Language Switcher -->
                    <div class="relative" data-login-lang>
                        <button
                            type="button"
                            class="inline-flex h-11 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-bold text-slate-700 shadow-2xs transition hover:border-forest-500 dark:border-slate-800 dark:bg-[#111827] dark:text-slate-200 sm:px-3"
                            @click="langOpen = !langOpen"
                        >
                            <Globe class="h-4 w-4 text-forest-500 dark:text-emerald-400" />
                            <span>{{ activeLocaleObj.flag }}</span>
                            <span class="hidden sm:inline">{{ activeLocaleObj.short }}</span>
                            <ChevronDown class="h-3.5 w-3.5 opacity-70" />
                        </button>

                        <div
                            v-if="langOpen"
                            class="absolute end-0 z-20 mt-2 w-48 rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xl dark:border-slate-800 dark:bg-[#111827]"
                        >
                            <button
                                v-for="item in SUPPORTED_LOCALES"
                                :key="item.code"
                                type="button"
                                :class="[
                                    'flex min-h-[40px] w-full items-center justify-between rounded-xl px-3 py-2 text-start text-sm font-medium transition',
                                    item.code === locale
                                        ? 'bg-forest-700 text-white dark:bg-emerald-500/15 dark:text-emerald-300'
                                        : 'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800',
                                ]"
                                @click="selectLocale(item.code)"
                            >
                                <span class="flex items-center gap-2">
                                    <span>{{ item.flag }}</span>
                                    <span>{{ item.label }}</span>
                                </span>
                                <span class="text-[11px] font-bold opacity-80">{{ item.short }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Dark Mode Switcher -->
                    <button
                        type="button"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-700 shadow-2xs transition hover:border-forest-500 dark:border-slate-800 dark:bg-[#111827] dark:text-amberGold-500"
                        :aria-label="isDark ? t('nav.lightMode') : t('nav.darkMode')"
                        @click="toggleDarkMode"
                    >
                        <Sun v-if="isDark" class="h-5 w-5" />
                        <Moon v-else class="h-5 w-5" />
                    </button>
                </div>
            </header>

            <!-- [CTRL+F ANCHOR] UNIFIED-AUTH-CARD-CLEAN-MATTE -->
            <main class="w-full">
            <div class="grid w-full grid-cols-1 overflow-hidden rounded-2xl border border-slate-200/90 bg-white shadow-lg dark:border-slate-800 dark:bg-[#111827] dark:shadow-none lg:grid-cols-2">
                <!-- Left (Desktop) / Top Compact Header (Mobile <1024px) Clean Matte Banner -->
                <section class="relative flex flex-col justify-between overflow-hidden bg-forest-700 p-5 text-white dark:border-b dark:border-slate-800 dark:bg-[#0E1525] sm:p-7 lg:border-b-0 lg:border-e lg:p-10">
                    <div class="relative z-10 space-y-4 lg:space-y-6">
                        <div class="inline-flex items-center gap-2 rounded-full bg-white/15 px-3 py-1 text-[11px] font-bold tracking-wide text-amber-200 backdrop-blur-xs sm:text-xs">
                            <Sparkles class="h-3.5 w-3.5 text-amberGold-500" />
                            <span>{{ t('app.tagline') }}</span>
                        </div>

                        <div class="space-y-2 lg:space-y-3">
                            <h1 class="text-xl font-extrabold tracking-tight sm:text-2xl lg:text-4xl">
                                {{ t('auth.title') }}
                            </h1>
                            <p class="max-w-lg text-xs leading-relaxed text-emerald-50/90 sm:text-sm lg:text-base">
                                {{ t('auth.subtitle') }}
                            </p>
                        </div>

                        <!-- Compact Highlights Strip -->
                        <div class="grid grid-cols-3 gap-2 pt-1 sm:gap-3 lg:pt-2">
                            <div class="rounded-xl border border-white/15 bg-white/10 p-2.5 backdrop-blur-xs sm:rounded-2xl sm:p-3.5">
                                <p class="text-lg font-extrabold text-white sm:text-2xl">100</p>
                                <p class="truncate text-[10px] font-medium text-emerald-100 sm:text-[11px]">
                                    {{ t('dashboard.kpi.activePopulation') }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-white/15 bg-white/10 p-2.5 backdrop-blur-xs sm:rounded-2xl sm:p-3.5">
                                <p class="text-lg font-extrabold text-amberGold-500 sm:text-2xl">~35L</p>
                                <p class="truncate text-[10px] font-medium text-emerald-100 sm:text-[11px]">
                                    {{ t('dashboard.kpi.milkToday') }}
                                </p>
                            </div>
                            <div class="rounded-xl border border-white/15 bg-white/10 p-2.5 backdrop-blur-xs sm:rounded-2xl sm:p-3.5">
                                <p class="text-lg font-extrabold text-white sm:text-2xl">12 ⭐</p>
                                <p class="truncate text-[10px] font-medium text-emerald-100 sm:text-[11px]">
                                    {{ t('dashboard.breedBreakdown.superiorTag') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Partner Identity Strip -->
                    <div class="relative z-10 mt-5 rounded-xl border border-white/20 bg-black/20 p-3 backdrop-blur-xs sm:rounded-2xl sm:p-4 lg:mt-8">
                        <div class="flex items-center gap-3">
                            <!-- [IMAGE-PLACEHOLDER] Lencana Mitra Goate Farm: /images/partners/logo_goate.jpeg -->
                            <img
                                src="/images/partners/logo_goate.jpeg"
                                alt="Logo Goate Farm Cirebon"
                                class="h-11 w-11 shrink-0 select-none rounded-xl border-2 border-amberGold-500 object-cover shadow-md sm:h-14 sm:w-14"
                                draggable="false"
                                @click="handleSecretLogoClick"
                            />
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold text-amber-300 sm:text-xs">
                                    <ShieldCheck class="h-3.5 w-3.5 shrink-0 sm:h-4 sm:w-4" />
                                    <span>{{ t('app.partnerBadge') }}</span>
                                </div>
                                <p class="truncate text-sm font-extrabold text-white sm:text-base">
                                    Goate Farm (Bianglala Farm)
                                </p>
                                <p class="truncate text-[11px] text-emerald-100/90 sm:text-xs">
                                    {{ t('app.partnerLocation') }}
                                </p>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- [CTRL+F ANCHOR] FORM-AUTH-LOGIN -->
                <section class="flex flex-col justify-center bg-white p-5 dark:bg-[#111827] sm:p-7 lg:p-10">
                    <div class="mb-5 lg:mb-6">
                        <h2 class="text-xl font-extrabold text-slate-900 dark:text-white sm:text-2xl">
                            {{ t('auth.submit') }}
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 sm:text-sm">
                            {{ t('auth.securityNote') }}
                        </p>
                    </div>

                    <form class="space-y-4" @submit.prevent="submitLogin">
                        <!-- Email Input -->
                        <div>
                            <label
                                for="email"
                                class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200"
                            >
                                {{ t('auth.emailLabel') }}
                            </label>
                            <div class="relative">
                                <Mail class="pointer-events-none absolute start-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="email"
                                    v-model="form.email"
                                    type="email"
                                    required
                                    autofocus
                                    autocomplete="username"
                                    :placeholder="t('auth.emailPlaceholder')"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white ps-11 pe-4 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20 focus:outline-none dark:border-slate-600 dark:bg-charcoal-900 dark:text-white dark:placeholder-slate-500"
                                />
                            </div>
                            <p v-if="form.errors.email" class="mt-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ form.errors.email }}
                            </p>
                        </div>

                        <!-- Password Input -->
                        <div>
                            <label
                                for="password"
                                class="mb-1.5 block text-sm font-bold text-slate-700 dark:text-slate-200"
                            >
                                {{ t('auth.passwordLabel') }}
                            </label>
                            <div class="relative">
                                <Lock class="pointer-events-none absolute start-3.5 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" />
                                <input
                                    id="password"
                                    v-model="form.password"
                                    :type="showPassword ? 'text' : 'password'"
                                    required
                                    autocomplete="current-password"
                                    :placeholder="t('auth.passwordPlaceholder')"
                                    class="h-12 w-full rounded-xl border border-slate-300 bg-white ps-11 pe-12 text-sm font-medium text-slate-900 placeholder-slate-400 transition focus:border-forest-500 focus:ring-2 focus:ring-forest-500/20 focus:outline-none dark:border-slate-600 dark:bg-charcoal-900 dark:text-white dark:placeholder-slate-500"
                                />
                                <button
                                    type="button"
                                    class="absolute end-2 top-1/2 inline-flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-lg text-slate-400 hover:text-forest-700 dark:hover:text-emerald-400"
                                    @click="showPassword = !showPassword"
                                >
                                    <EyeOff v-if="showPassword" class="h-4 w-4" />
                                    <Eye v-else class="h-4 w-4" />
                                </button>
                            </div>
                            <p v-if="form.errors.password" class="mt-1.5 text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ form.errors.password }}
                            </p>
                        </div>

                        <!-- Remember Me -->
                        <label class="flex min-h-[42px] cursor-pointer items-center gap-2.5 select-none">
                            <input
                                v-model="form.remember"
                                type="checkbox"
                                class="h-4 w-4 rounded border-slate-300 text-forest-700 focus:ring-forest-500 dark:border-slate-600 dark:bg-charcoal-900"
                            />
                            <span class="text-sm font-medium text-slate-600 dark:text-slate-300">
                                {{ t('auth.rememberMe') }}
                            </span>
                        </label>

                        <!-- Submit Button (Thumb-friendly h-12) -->
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-forest-700 px-5 text-sm font-bold text-white shadow-md shadow-forest-700/25 transition hover:bg-forest-500 focus:ring-2 focus:ring-forest-500/40 focus:outline-none disabled:opacity-60"
                        >
                            <span>{{ form.processing ? t('auth.signingIn') : t('auth.submit') }}</span>
                        </button>
                    </form>

                    <!-- [CTRL+F ANCHOR] PERMANENT-GOOGLE-OAUTH-BUTTON (Tampil permanen di bawah form kredensial) -->
                    <div class="my-5 flex items-center gap-3">
                        <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700" />
                        <span class="text-xs font-semibold text-slate-400 uppercase">{{ t('auth.orDivider') }}</span>
                        <div class="h-px flex-1 bg-slate-200 dark:bg-slate-700" />
                    </div>

                    <button
                        type="button"
                        class="flex h-12 w-full items-center justify-center gap-2.5 rounded-xl border border-slate-300 bg-white px-4 text-sm font-bold text-slate-700 transition hover:border-forest-500 hover:bg-forest-50 dark:border-slate-700 dark:bg-[#111827] dark:text-slate-200 dark:hover:bg-slate-800"
                        @click="handleGoogleOAuth"
                    >
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.45a5.52 5.52 0 0 1-2.4 3.62v3h3.88c2.27-2.09 3.56-5.17 3.56-8.65Z" />
                            <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.9l-3.88-3c-1.08.72-2.46 1.15-4.05 1.15-3.12 0-5.76-2.1-6.7-4.93H1.29v3.1A12 12 0 0 0 12 24Z" />
                            <path fill="#FBBC05" d="M5.3 14.32A7.2 7.2 0 0 1 4.92 12c0-.8.14-1.58.38-2.32V6.58H1.29A12 12 0 0 0 0 12c0 1.94.46 3.77 1.29 5.42l4.01-3.1Z" />
                            <path fill="#EA4335" d="M12 4.75c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.58l4.01 3.1c.94-2.83 3.58-4.93 6.7-4.93Z" />
                        </svg>
                        <span>{{ t('auth.googleLogin') }}</span>
                    </button>

                    <!-- [CTRL+F ANCHOR] GOOGLE-WHITELIST-VERIFY-BOX -->
                    <Transition
                        enter-active-class="transition duration-200 ease-out"
                        enter-from-class="opacity-0 -translate-y-1"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition duration-150 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 -translate-y-1"
                    >
                        <form
                            v-if="googlePanelOpen"
                            class="mt-3 space-y-2.5 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-900/80"
                            @submit.prevent="submitGoogleWhitelist"
                        >
                            <label
                                for="google-whitelist-email"
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300"
                            >
                                {{ t('auth.googleWhitelistLabel') }}
                            </label>
                            <div class="flex flex-col gap-2 sm:flex-row">
                                <input
                                    id="google-whitelist-email"
                                    v-model="googleForm.google_email"
                                    type="email"
                                    required
                                    :placeholder="t('auth.googleWhitelistPlaceholder')"
                                    class="h-11 flex-1 rounded-xl border border-slate-300 bg-white px-3.5 text-sm font-medium text-slate-900 placeholder-slate-400 focus:border-emerald-500 focus:ring-1 focus:ring-emerald-500 focus:outline-none dark:border-slate-700 dark:bg-[#111827] dark:text-slate-100 dark:placeholder-slate-500"
                                />
                                <button
                                    type="submit"
                                    :disabled="googleForm.processing"
                                    class="inline-flex h-11 shrink-0 items-center justify-center rounded-xl bg-forest-700 px-4 text-xs font-bold text-white transition hover:bg-forest-500 disabled:opacity-60 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                                >
                                    {{ googleForm.processing ? t('auth.signingIn') : t('auth.googleVerifyBtn') }}
                                </button>
                            </div>
                            <p v-if="googleForm.errors.google_email" class="text-xs font-semibold text-red-600 dark:text-red-400">
                                {{ googleForm.errors.google_email }}
                            </p>
                        </form>
                    </Transition>

                    <!-- [CTRL+F ANCHOR] SECRET-DEMO-BOX-EASTER-EGG (Tersembunyi secara default, toggle via 3x klik logo) -->
                    <Transition
                        enter-active-class="transition duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-1.5"
                        enter-to-class="opacity-100 translate-y-0"
                        leave-active-class="transition duration-200 ease-in"
                        leave-from-class="opacity-100 translate-y-0"
                        leave-to-class="opacity-0 translate-y-1"
                    >
                        <div
                            v-if="showDemoBox"
                            class="mt-5 rounded-2xl border border-forest-100 bg-forest-50/70 p-3.5 dark:border-slate-700 dark:bg-charcoal-900/70 sm:p-4"
                        >
                            <p class="mb-2.5 flex items-center gap-1.5 text-xs font-bold text-forest-700 uppercase dark:text-emerald-400">
                                <UserCheck class="h-4 w-4 shrink-0" />
                                <span>{{ t('auth.quickAccountsTitle') }}</span>
                            </p>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <button
                                    type="button"
                                    class="flex min-h-[48px] flex-col items-start justify-center rounded-xl border border-forest-200 bg-white px-3 py-2 text-start transition hover:border-forest-500 dark:border-slate-700 dark:bg-charcoal-800 dark:hover:border-emerald-500"
                                    @click="fillDemo('dwi@kambingku.id')"
                                >
                                    <span class="text-xs font-bold text-slate-900 dark:text-white">{{ t('auth.quickDwi') }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">dwi@kambingku.id</span>
                                </button>
                                <button
                                    type="button"
                                    class="flex min-h-[48px] flex-col items-start justify-center rounded-xl border border-forest-200 bg-white px-3 py-2 text-start transition hover:border-amberGold-500 dark:border-slate-700 dark:bg-charcoal-800 dark:hover:border-amberGold-500"
                                    @click="fillDemo('hesti@kambingku.id')"
                                >
                                    <span class="text-xs font-bold text-slate-900 dark:text-white">{{ t('auth.quickHesti') }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">hesti@kambingku.id</span>
                                </button>
                            </div>
                        </div>
                    </Transition>
                </section>
            </div>
            </main>

            <footer class="pt-1 text-center text-xs text-slate-500 dark:text-slate-400">
                &copy; {{ new Date().getFullYear() }} KambingKu — Digital Goat Farm Assistant &bull; Goate Farm Cirebon
            </footer>
        </div>
    </div>
</template>
