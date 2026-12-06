<!--
  [PAGE-DESCRIPTION] Layout Shell Navigasi Full-Viewport Docked (AppLayout.vue) untuk KambingKu:
    - Kontainer induk absolut 100% viewport (h-screen w-screen overflow-hidden flex bg-slate-100 dark:bg-slate-950) tanpa pembungkus luar max-w/mx-auto.
    - Sidebar kiri menempel rapat penuh dari atas sampai bawah (w-64 h-full shrink-0 border-e dark:border-slate-800/80 dark:bg-[#0F172A]) di desktop dan off-canvas drawer di mobile/tablet (<1024px).
    - Navbar menempel rapat di atas area kerja (h-16 w-full shrink-0 border-b dark:border-slate-800/80 dark:bg-[#0F172A]) dan konten scrollable mandiri di bawahnya.
    - Avatar foto profil tajam (h-9 w-9 rounded-full object-cover object-center ring-1 ring-slate-700 shrink-0 aspect-square + image-rendering: -webkit-optimize-contrast).
  [CTRL+F ANCHOR] LAYOUT-SHELL-APPLAYOUT
  [IMAGE-PLACEHOLDER]
    - Logo Mode Terang Transparan: /images/logo/light-toggle.png
    - Logo Mode Gelap Transparan: /images/logo/dark-toggle-v2.png
    - Lencana Mitra Goate Farm: /images/partners/logo_goate.jpeg
    - Avatar Pengguna: user.profile_photo_url (/storage/avatars/...) atau inisial fallback
-->

<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { SUPPORTED_LOCALES, setAppLocale } from '@/i18n';
import {
    CalendarDays,
    ChevronDown,
    ChevronRight,
    ClipboardPlus,
    FileBadge2,
    Globe,
    HeartPulse,
    LayoutDashboard,
    LogIn,
    LogOut,
    Menu,
    Milk,
    Moon,
    Sprout,
    Sun,
    User,
    X,
} from 'lucide-vue-next';

const props = defineProps({
    pageTitle: {
        type: String,
        default: '',
    },
});

const { t, locale } = useI18n();
const page = usePage();

const sidebarOpen = ref(false);
const langDropdownOpen = ref(false);
const isDark = ref(false);

const user = computed(() => page.props.auth?.user || null);
const farmMeta = computed(() => page.props.farmMeta || {});
const currentUrl = computed(() => page.url || '/dashboard');

const activeLocaleObj = computed(() => {
    return SUPPORTED_LOCALES.find((item) => item.code === locale.value) || SUPPORTED_LOCALES[0];
});

const isManager = computed(() => user.value?.role === 'manager_kandang');
const isProfileActive = computed(() => currentUrl.value.startsWith('/profile'));
const userInitials = computed(() => (user.value?.name || 'KK').trim().slice(0, 2).toUpperCase());

// [CTRL+F ANCHOR] MOBILE-BOTTOM-NAV-LABELS
const mobileTernakLabel = computed(() => (locale.value === 'id' ? 'Ternak' : t('nav.ternak').split(' ')[0]));
const mobileSusuLabel = computed(() => (locale.value === 'id' ? 'Susu' : t('nav.susu').split(' ')[0]));

// [CTRL+F ANCHOR] MENU-8-HALAMAN-WEB
const navigationGroups = computed(() => [
    {
        label: t('nav.sectionMain'),
        items: [
            {
                key: 'dashboard',
                name: t('nav.dashboard'),
                href: '/dashboard',
                icon: LayoutDashboard,
                active: currentUrl.value === '/dashboard',
            },
            {
                // [CTRL+F ANCHOR] SIDEBAR-NAV-DATA-TERNAK-SILSILAH
                key: 'ternak',
                name: t('nav.ternak'),
                href: '/ternak',
                icon: Sprout,
                active: currentUrl.value === '/ternak',
            },
            {
                key: 'mutasi',
                name: t('nav.mutasi'),
                href: '/ternak/create',
                icon: ClipboardPlus,
                active: currentUrl.value.startsWith('/ternak/create'),
                badge: t('nav.managerOnly'),
                managerFocus: true,
            },
            {
                key: 'detail-ternak',
                name: t('nav.detailTernak'),
                href: '/ternak/1',
                icon: FileBadge2,
                active: /^\/ternak\/\d+/.test(currentUrl.value),
            },
        ],
    },
    {
        label: t('nav.sectionManagement'),
        items: [
            {
                key: 'susu',
                name: t('nav.susu'),
                href: '/susu',
                icon: Milk,
                active: currentUrl.value.startsWith('/susu'),
                alertDot: Boolean(farmMeta.value.isFeedCritical),
            },
            {
                key: 'kesehatan',
                name: t('nav.kesehatan'),
                href: '/kesehatan',
                icon: HeartPulse,
                active: currentUrl.value.startsWith('/kesehatan'),
                badge: t('nav.managerOnly'),
                managerFocus: true,
            },
            {
                key: 'jadwal',
                name: t('nav.jadwal'),
                href: '/jadwal',
                icon: CalendarDays,
                active: currentUrl.value.startsWith('/jadwal'),
            },
        ],
    },
    {
        label: t('nav.sectionSystem'),
        items: [
            {
                key: 'login',
                name: t('nav.loginSwitch'),
                href: '/login',
                icon: LogIn,
                active: currentUrl.value.startsWith('/login'),
            },
        ],
    },
]);

function syncThemeState() {
    isDark.value = document.documentElement.classList.contains('dark');
}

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
    langDropdownOpen.value = false;
}

function handleLogout() {
    sidebarOpen.value = false;
    router.post('/logout');
}

function handleOutsideClick(event) {
    if (!event.target.closest('[data-lang-switcher]')) {
        langDropdownOpen.value = false;
    }
}

function handleKeydown(event) {
    if (event.key === 'Escape') {
        sidebarOpen.value = false;
        langDropdownOpen.value = false;
    }
}

onMounted(() => {
    syncThemeState();
    document.addEventListener('click', handleOutsideClick);
    document.addEventListener('keydown', handleKeydown);
});

onUnmounted(() => {
    document.removeEventListener('click', handleOutsideClick);
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <!-- [CTRL+F ANCHOR] DOCKED-FULL-VIEWPORT-SHELL -->
    <div class="h-screen w-screen overflow-hidden flex bg-slate-100 text-slate-900 dark:bg-slate-950 dark:text-slate-100">
        <!-- [CTRL+F ANCHOR] COMPONENT-MOBILE-SIDEBAR-BACKDROP -->
        <Transition
            enter-active-class="transition-opacity duration-200 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition-opacity duration-150 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="sidebarOpen"
                class="fixed inset-0 z-40 bg-black/75 backdrop-blur-xs lg:hidden"
                aria-hidden="true"
                @click="sidebarOpen = false"
            />
        </Transition>

        <!-- [CTRL+F ANCHOR] COMPONENT-SIDEBAR-DOCKED-LEFT -->
        <aside
            :class="[
                'fixed inset-y-0 start-0 z-50 w-64 h-full shrink-0 border-e border-slate-200 dark:border-slate-800/80 bg-white dark:bg-[#0F172A] flex flex-col transition-transform duration-200 ease-out lg:static lg:z-auto lg:translate-x-0',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full lg:rtl:translate-x-0',
            ]"
        >
            <!-- Brand Header inside Sidebar -->
            <div class="h-16 w-full shrink-0 flex items-center justify-between border-b border-slate-200 px-5 dark:border-slate-800/80">
                <Link
                    href="/dashboard"
                    class="flex min-w-0 items-center focus:outline-none"
                    @click="sidebarOpen = false"
                >
                    <!-- [IMAGE-PLACEHOLDER] Logo Mode Terang Transparan (/images/logo/light-toggle.png) & Mode Gelap (/images/logo/dark-toggle-v2.png) -->
                    <img
                        src="/images/logo/light-toggle.png"
                        alt="KambingKu Logo Light"
                        class="block h-8 w-auto max-w-[180px] object-contain dark:hidden"
                    />
                    <img
                        src="/images/logo/dark-toggle-v2.png"
                        alt="KambingKu Logo Dark"
                        class="hidden h-8 w-auto max-w-[180px] object-contain dark:block"
                    />
                </Link>

                <button
                    type="button"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white lg:hidden"
                    :aria-label="t('nav.closeMenu')"
                    @click="sidebarOpen = false"
                >
                    <X class="h-5 w-5" />
                </button>
            </div>

            <!-- [CTRL+F ANCHOR] COMPONENT-PARTNER-STRIP (Single-layer docked partner row, zero nested cards) -->
            <div class="shrink-0 border-b border-slate-200 px-4 py-3 dark:border-slate-800/80">
                <div class="flex items-center gap-3">
                    <!-- [IMAGE-PLACEHOLDER] Lencana Kemitraan Goate Farm: /images/partners/logo_goate.jpeg -->
                    <img
                        src="/images/partners/logo_goate.jpeg"
                        alt="Logo Mitra Goate Farm Cirebon"
                        class="h-9 w-9 shrink-0 rounded-lg border border-slate-200 object-cover dark:border-slate-700"
                    />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">
                            {{ farmMeta.partnerName || 'Goate Farm' }}
                        </p>
                        <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                            {{ t('app.partnerLocation') }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Scrollable 8-Page Navigation List (scrollbar-none removes vertical scrollbar) -->
            <nav class="flex-1 space-y-5 overflow-y-auto scrollbar-none px-3 py-4">
                <div v-for="group in navigationGroups" :key="group.label" class="space-y-0.5">
                    <p class="px-3 pb-1.5 text-[10px] font-semibold tracking-wider text-slate-400 uppercase dark:text-slate-500">
                        {{ group.label }}
                    </p>
                    <Link
                        v-for="item in group.items"
                        :key="item.key"
                        :href="item.href"
                        :class="[
                            'group flex min-h-[42px] items-center justify-between gap-2.5 rounded-lg px-3 py-2 text-[13px] font-medium transition-colors',
                            item.active
                                ? 'bg-forest-700 text-white dark:bg-slate-800/90 dark:text-white'
                                : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/50 dark:hover:text-slate-100',
                        ]"
                        @click="sidebarOpen = false"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <component
                                :is="item.icon"
                                :class="[
                                    'h-[17px] w-[17px] shrink-0 transition-colors',
                                    item.active
                                        ? 'text-amberGold-500 dark:text-emerald-400'
                                        : 'text-slate-400 group-hover:text-forest-700 dark:text-slate-500 dark:group-hover:text-slate-200',
                                ]"
                            />
                            <span class="truncate">{{ item.name }}</span>
                        </span>

                        <span class="flex shrink-0 items-center gap-1.5">
                            <span
                                v-if="item.alertDot"
                                class="inline-flex h-2 w-2 rounded-full bg-red-500"
                                title="Stok ampas tahu kritis"
                            />
                            <span
                                v-else-if="item.badge && !isManager"
                                class="text-[10px] font-medium text-amber-600 dark:text-amber-400"
                            >
                                {{ item.badge }}
                            </span>
                        </span>
                    </Link>
                </div>
            </nav>

            <!-- [CTRL+F ANCHOR] COMPONENT-SIDEBAR-PROFILE-ROW -->
            <div v-if="user" class="shrink-0 border-t border-slate-200 px-3 py-3 dark:border-slate-800/80">
                <div class="flex items-center justify-between gap-1.5">
                    <Link
                        href="/profile"
                        :class="[
                            'group flex min-w-0 flex-1 items-center gap-2.5 rounded-lg p-1.5 text-start transition-colors focus:outline-none',
                            isProfileActive
                                ? 'bg-slate-100 dark:bg-slate-800'
                                : 'hover:bg-slate-100 dark:hover:bg-slate-800/60',
                        ]"
                        :title="t('nav.manageProfile')"
                        @click="sidebarOpen = false"
                    >
                        <!-- [CTRL+F ANCHOR] AVATAR-SIDEBAR-PROFILE -->
                        <!-- [IMAGE-PLACEHOLDER] Avatar Pengguna Sidebar: user.profile_photo_url atau inisial -->
                        <img
                            v-if="user.profile_photo_url"
                            :src="user.profile_photo_url"
                            :alt="user.name"
                            class="h-9 w-9 rounded-full object-cover object-center ring-1 ring-slate-700 shrink-0 aspect-square"
                            style="image-rendering: -webkit-optimize-contrast;"
                        />
                        <div
                            v-else
                            class="flex h-9 w-9 rounded-full shrink-0 aspect-square items-center justify-center bg-forest-700 text-xs font-bold text-white ring-1 ring-slate-700 dark:bg-slate-800 dark:text-emerald-400"
                        >
                            {{ userInitials }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-slate-900 dark:text-white">
                                {{ user.name }}
                            </p>
                            <p class="truncate text-[11px] text-slate-500 dark:text-slate-400">
                                {{ isManager ? t('nav.roleManager') : t('nav.roleOwner') }}
                            </p>
                        </div>
                        <ChevronRight class="h-4 w-4 shrink-0 text-slate-400 transition group-hover:translate-x-0.5 dark:text-slate-500" />
                    </Link>

                    <button
                        type="button"
                        class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg text-slate-500 transition hover:bg-red-50 hover:text-red-600 dark:text-slate-400 dark:hover:bg-red-950/50 dark:hover:text-red-400"
                        :title="t('nav.logout')"
                        :aria-label="t('nav.logout')"
                        @click="handleLogout"
                    >
                        <LogOut class="h-4 w-4" />
                    </button>
                </div>
            </div>
        </aside>

        <!-- [CTRL+F ANCHOR] WORKSPACE-MAIN-COLUMN -->
        <div class="flex-1 h-full flex flex-col min-w-0 overflow-hidden">
            <!-- [CTRL+F ANCHOR] COMPONENT-HEADER-NAVBAR -->
            <header class="h-16 w-full shrink-0 border-b border-slate-200 dark:border-slate-800/80 bg-white dark:bg-[#0F172A] px-4 sm:px-6 flex items-center justify-between gap-2">
                <!-- Left: Hamburger (<1024px) + Mobile Logo + Desktop Title -->
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-700 transition hover:bg-slate-100 dark:border-slate-800 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
                        :aria-label="t('nav.openMenu')"
                        :aria-expanded="sidebarOpen"
                        @click="sidebarOpen = true"
                    >
                        <Menu class="h-5 w-5" />
                    </button>

                    <!-- Mobile & Tablet Brand Logo -->
                    <Link href="/dashboard" class="flex min-w-0 items-center lg:hidden">
                        <!-- [IMAGE-PLACEHOLDER] Logo Navbar Adaptif Light (/images/logo/light-toggle.png) & Dark (/images/logo/dark-toggle-v2.png) -->
                        <img
                            src="/images/logo/light-toggle.png"
                            alt="KambingKu Light Logo"
                            class="block h-8 w-auto max-w-[165px] object-contain dark:hidden sm:h-9"
                        />
                        <img
                            src="/images/logo/dark-toggle-v2.png"
                            alt="KambingKu Dark Logo"
                            class="hidden h-8 w-auto max-w-[165px] object-contain dark:block sm:h-9"
                        />
                    </Link>

                    <!-- Desktop Page Title -->
                    <div class="hidden min-w-0 items-center gap-3 lg:flex">
                        <h1 class="truncate text-base font-bold tracking-tight text-slate-900 dark:text-white">
                            {{ pageTitle || t('nav.dashboard') }}
                        </h1>
                        <span class="h-1 w-1 rounded-full bg-slate-300 dark:bg-slate-700" />
                        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
                            {{ farmMeta.partnerName || 'Goate Farm' }}
                        </span>
                    </div>
                </div>

                <!-- Right: Feed Status Dot, Language Switcher, Theme Toggle, Sharp Navbar Avatar -->
                <div class="flex shrink-0 items-center gap-2">
                    <Link
                        v-if="farmMeta.isFeedCritical"
                        href="/dashboard"
                        class="hidden items-center gap-2 rounded-lg border border-red-300 bg-red-50 px-2.5 py-1.5 text-xs font-medium text-red-700 transition hover:bg-red-100 dark:border-red-500/40 dark:bg-red-950/30 dark:text-red-400 md:inline-flex"
                    >
                        <span class="h-2 w-2 rounded-full bg-red-500" />
                        <span>{{ farmMeta.ampasTahuBags }} {{ t('dashboard.kpi.unitBags') }}</span>
                    </Link>

                    <!-- [CTRL+F ANCHOR] COMPONENT-I18N-SWITCHER -->
                    <div class="relative" data-lang-switcher>
                        <button
                            type="button"
                            class="inline-flex h-9 items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-slate-700"
                            :aria-label="t('nav.language')"
                            @click="langDropdownOpen = !langDropdownOpen"
                        >
                            <Globe class="h-3.5 w-3.5 text-slate-400" />
                            <span>{{ activeLocaleObj.flag }}</span>
                            <span class="hidden sm:inline">{{ activeLocaleObj.short }}</span>
                            <ChevronDown class="h-3.5 w-3.5 opacity-60" />
                        </button>

                        <Transition
                            enter-active-class="transition duration-150 ease-out"
                            enter-from-class="scale-95 opacity-0"
                            enter-to-class="scale-100 opacity-100"
                            leave-active-class="transition duration-100 ease-in"
                            leave-from-class="scale-100 opacity-100"
                            leave-to-class="scale-95 opacity-0"
                        >
                            <div
                                v-if="langDropdownOpen"
                                class="absolute end-0 z-50 mt-2 w-52 origin-top-right rounded-xl border border-slate-200 bg-white p-1.5 shadow-lg dark:border-slate-800 dark:bg-[#111827]"
                            >
                                <button
                                    v-for="item in SUPPORTED_LOCALES"
                                    :key="item.code"
                                    type="button"
                                    :class="[
                                        'flex min-h-[38px] w-full items-center justify-between rounded-lg px-3 py-1.5 text-start text-sm font-medium transition',
                                        item.code === locale
                                            ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                                            : 'text-slate-700 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-800/60',
                                    ]"
                                    @click="selectLocale(item.code)"
                                >
                                    <span class="flex items-center gap-2.5">
                                        <span class="text-base">{{ item.flag }}</span>
                                        <span>{{ item.label }}</span>
                                    </span>
                                    <span class="text-[11px] font-semibold opacity-70">{{ item.short }}</span>
                                </button>
                            </div>
                        </Transition>
                    </div>

                    <!-- [CTRL+F ANCHOR] COMPONENT-DARK-MODE-TOGGLE -->
                    <button
                        type="button"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 transition hover:border-slate-300 dark:border-slate-800 dark:bg-slate-900 dark:text-amberGold-500 dark:hover:border-slate-700"
                        :title="isDark ? t('nav.lightMode') : t('nav.darkMode')"
                        :aria-label="isDark ? t('nav.lightMode') : t('nav.darkMode')"
                        @click="toggleDarkMode"
                    >
                        <Sun v-if="isDark" class="h-4 w-4" />
                        <Moon v-else class="h-4 w-4" />
                    </button>

                    <!-- [CTRL+F ANCHOR] AVATAR-NAVBAR-PROFILE -->
                    <Link
                        v-if="user"
                        href="/profile"
                        class="inline-flex shrink-0 items-center justify-center rounded-full transition hover:opacity-90 focus:outline-none"
                        :title="`${user.name} — ${t('nav.manageProfile')}`"
                        :aria-label="t('nav.manageProfile')"
                    >
                        <!-- [IMAGE-PLACEHOLDER] Avatar Navbar: user.profile_photo_url atau inisial -->
                        <img
                            v-if="user.profile_photo_url"
                            :src="user.profile_photo_url"
                            :alt="user.name"
                            class="h-9 w-9 rounded-full object-cover object-center ring-1 ring-slate-700 shrink-0 aspect-square"
                            style="image-rendering: -webkit-optimize-contrast;"
                        />
                        <span
                            v-else
                            class="flex h-9 w-9 rounded-full shrink-0 aspect-square items-center justify-center bg-forest-700 text-xs font-bold text-white ring-1 ring-slate-700 dark:bg-slate-800 dark:text-emerald-400"
                        >
                            {{ userInitials }}
                        </span>
                    </Link>
                </div>
            </header>

            <!-- [CTRL+F ANCHOR] WORKSPACE-SCROLLABLE-CONTENT & RESPONSIVE-MAIN-PADDING -->
            <main class="flex-1 overflow-y-auto overflow-x-hidden">
                <div class="p-4 pb-24 sm:p-5 sm:pb-24 md:p-6 md:pb-6 lg:p-6 xl:p-8 max-w-7xl mx-auto w-full space-y-5 sm:space-y-6">
                    <!-- Flash Notifications -->
                    <div v-if="page.props.flash?.success || page.props.flash?.error" class="space-y-2">
                        <div
                            v-if="page.props.flash?.success"
                            class="rounded-xl border border-emerald-500/30 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900 dark:bg-emerald-950/30 dark:text-emerald-300"
                        >
                            {{ page.props.flash.success }}
                        </div>
                        <div
                            v-if="page.props.flash?.error"
                            class="rounded-xl border border-red-500/40 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 dark:bg-red-950/30 dark:text-red-300"
                        >
                            {{ page.props.flash.error }}
                        </div>
                    </div>

                    <slot />
                </div>
            </main>
        </div>

        <!-- [CTRL+F ANCHOR] COMPONENT-MOBILE-BOTTOM-NAV -->
        <nav
            class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-sm dark:border-slate-800/80 dark:bg-[#0F172A]/95 md:hidden"
            aria-label="Mobile Quick Navigation"
        >
            <div class="grid grid-cols-4 gap-1 px-2 py-1.5">
                <Link
                    href="/dashboard"
                    :class="[
                        'flex min-h-[52px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-semibold transition-colors',
                        currentUrl === '/dashboard'
                            ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                            : 'text-slate-600 dark:text-slate-400',
                    ]"
                >
                    <LayoutDashboard class="h-5 w-5 shrink-0" />
                    <span class="max-w-full truncate">{{ t('nav.dashboard') }}</span>
                </Link>

                <Link
                    href="/ternak"
                    :class="[
                        'flex min-h-[52px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-semibold transition-colors',
                        currentUrl.startsWith('/ternak')
                            ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                            : 'text-slate-600 dark:text-slate-400',
                    ]"
                >
                    <Sprout class="h-5 w-5 shrink-0" />
                    <span class="max-w-full truncate">{{ mobileTernakLabel }}</span>
                </Link>

                <Link
                    href="/susu"
                    :class="[
                        'relative flex min-h-[52px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-semibold transition-colors',
                        currentUrl.startsWith('/susu')
                            ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                            : 'text-slate-600 dark:text-slate-400',
                    ]"
                >
                    <Milk class="h-5 w-5 shrink-0" />
                    <span class="max-w-full truncate">{{ mobileSusuLabel }}</span>
                    <span
                        v-if="farmMeta.isFeedCritical"
                        class="absolute top-2 end-4 h-2 w-2 rounded-full bg-red-500"
                    />
                </Link>

                <Link
                    href="/profile"
                    :class="[
                        'flex min-h-[52px] flex-col items-center justify-center gap-1 rounded-xl px-1 text-[11px] font-semibold transition-colors',
                        isProfileActive
                            ? 'bg-forest-700 text-white dark:bg-slate-800 dark:text-white'
                            : 'text-slate-600 dark:text-slate-400',
                    ]"
                >
                    <User class="h-5 w-5 shrink-0" />
                    <span class="max-w-full truncate">{{ t('nav.profile') }}</span>
                </Link>
            </div>
        </nav>
    </div>
</template>
