{{--
  [PAGE-DESCRIPTION] Root template Blade untuk aplikasi SPA Monolith Inertia.js + Vue 3 KambingKu.
  [CTRL+F ANCHOR] VIEW-ROOT-INERTIA-APP
  [IMAGE-PLACEHOLDER] Favicon & logo resmi KambingKu berada di /images/logo/light-toggle.png dan /images/logo/dark-toggle-v2.png.
--}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#1E5E2E">
    <title inertia>KambingKu — Digital Goat Farm Assistant</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    <script>
        (function () {
            try {
                var savedTheme = localStorage.getItem('kambingku_theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (savedTheme === 'dark' || (!savedTheme && prefersDark)) {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
                var savedLocale = localStorage.getItem('kambingku_locale') || 'id';
                document.documentElement.lang = savedLocale;
                document.documentElement.dir = savedLocale === 'ar' ? 'rtl' : 'ltr';
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @inertiaHead
</head>
<body class="font-sans antialiased bg-slate-100 text-slate-800 dark:bg-[#0B0F17] dark:text-slate-100">
    @inertia
</body>
</html>
