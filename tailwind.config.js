/**
 * [PAGE-DESCRIPTION] Konfigurasi resmi Tailwind CSS KambingKu sesuai Bab 3.1 MPD v2 + Clean Matte Dark Mode (#0B0F17 canvas & #111827 cards).
 * [CTRL+F ANCHOR] CONFIG-TAILWIND-THEME
 * [IMAGE-PLACEHOLDER] Aset logo transparan & mitra berada di public/images/logo/ dan public/images/partners/.
 */

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                forest: {
                    50: '#f2f9f4',
                    100: '#e1f2e6',
                    500: '#2E7D32', // Emerald Green Utama
                    700: '#1E5E2E', // Deep Forest Meadow Green (Warna Identitas Resmi)
                    900: '#14401f',
                },
                amberGold: {
                    500: '#F59E0B', // Bintang Emas Indukan Unggul
                },
                charcoal: {
                    800: '#111827', // Clean Matte Card Dark Mode
                    900: '#0B0F17', // Clean Matte Canvas Dark Mode
                },
                obsidian: {
                    900: '#111827',
                    950: '#0B0F17',
                },
            },
            fontFamily: {
                sans: [
                    'Plus Jakarta Sans',
                    'Instrument Sans',
                    'ui-sans-serif',
                    'system-ui',
                    'sans-serif',
                ],
            },
        },
    },
    plugins: [],
};
