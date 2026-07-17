<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#0a0a1a">

        <title>{{ config('app.name', 'LifeOS') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- Prevent dark-mode flash: apply stored theme before paint -->
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('theme');
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var dark = stored ? stored === 'dark' : true; /* dark by default */
                    if (dark) document.documentElement.classList.add('dark');
                } catch (e) {}
            })();
        </script>
    </head>
    <body class="font-sans antialiased min-h-screen">
        <div class="min-h-screen bg-cream text-midnight-900 dark:bg-midnight-950 dark:text-cream">
            @yield('app-shell', $slot)
        </div>
    </body>
</html>
