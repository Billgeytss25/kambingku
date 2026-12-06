<!--
  [PAGE-DESCRIPTION] Komponen ikon siluet kambing ringan berbasis SVG (Icon-Based UI) yang menyesuaikan warna aksen 4 ras Goate Farm (Saanen, Sapera, PE, Pigmi).
  [CTRL+F ANCHOR] COMPONENT-GOAT-BREED-ICON
  [IMAGE-PLACEHOLDER] Siluet vektor SVG ringan pengganti foto berat untuk menjaga waktu muat katalog 100 ekor < 2 detik.
-->

<script setup>
import { computed } from 'vue';

const props = defineProps({
    breed: {
        type: String,
        default: 'Saanen',
    },
    size: {
        type: String,
        default: 'md', // sm | md | lg
    },
});

const sizeClass = computed(() => {
    if (props.size === 'lg') return 'h-16 w-16';
    if (props.size === 'sm') return 'h-7 w-7';
    return 'h-9 w-9';
});

const iconSizeClass = computed(() => {
    if (props.size === 'lg') return 'h-9 w-9';
    if (props.size === 'sm') return 'h-4 w-4';
    return 'h-5 w-5';
});

const colorClass = computed(() => {
    switch (props.breed) {
        case 'Saanen':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-500/10 dark:text-emerald-400 dark:border-emerald-500/25';
        case 'Sapera':
            return 'bg-teal-50 text-teal-700 border-teal-200 dark:bg-teal-500/10 dark:text-teal-400 dark:border-teal-500/25';
        case 'PE':
            return 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-500/10 dark:text-amber-400 dark:border-amber-500/25';
        default:
            return 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-500/10 dark:text-sky-400 dark:border-sky-500/25';
    }
});
</script>

<template>
    <div
        :class="[
            'inline-flex shrink-0 items-center justify-center rounded-xl border',
            sizeClass,
            colorClass,
        ]"
        :title="`Ras ${breed}`"
    >
        <!-- Minimalist Goat Head Silhouette SVG -->
        <svg
            :class="iconSizeClass"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
            stroke-width="1.8"
            stroke-linecap="round"
            stroke-linejoin="round"
            aria-hidden="true"
        >
            <path d="M7 5c-1-1.5-2.5-2-4-2 1 1.5 1.5 3 2 4.5" />
            <path d="M17 5c1-1.5 2.5-2 4-2-1 1.5-1.5 3-2 4.5" />
            <path d="M5 9.5C3.5 10 2.5 12 2.5 14c1.2 0 2.3-.5 3-1.2" />
            <path d="M19 9.5c1.5.5 2.5 2.5 2.5 4.5-1.2 0-2.3-.5-3-1.2" />
            <path d="M6.5 8.5C7 6.5 9.2 5.5 12 5.5s5 1 5.5 3l.5 4.2c.2 2-.8 4-2.5 5.3L14 19.5c-.6.5-1.3.7-2 .7s-1.4-.2-2-.7L8.5 18C6.8 16.7 5.8 14.7 6 12.7l.5-4.2Z" />
            <circle cx="9.5" cy="11.5" r="0.7" fill="currentColor" />
            <circle cx="14.5" cy="11.5" r="0.7" fill="currentColor" />
            <path d="M10.5 15.8c.5.4 1 .6 1.5.6s1-.2 1.5-.6" />
        </svg>
    </div>
</template>
