<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ config('app.name', 'LifeOS') }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        <script>
            (function () {
                try {
                    var stored = localStorage.getItem('theme');
                    var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    var dark = stored ? stored === 'dark' : true;
                    document.documentElement.classList.toggle('dark', dark);
                } catch (e) {}
            })();
        </script>
    </head>
    <body class="font-sans antialiased">
        <div class="flex min-h-screen flex-col items-center justify-center bg-cream px-4 py-10 dark:bg-midnight-950">
            <div class="pointer-events-none fixed -top-32 left-1/2 h-72 w-72 -translate-x-1/2 rounded-full bg-violet/20 blur-3xl"></div>
            <a href="/" wire:navigate class="mb-8 flex items-center gap-2">
                <div class="grid h-11 w-11 place-items-center rounded-xl bg-gradient-to-br from-violet to-teal text-white shadow-lg shadow-violet/30">
                    <svg viewBox="0 0 24 24" class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M2 12h20" opacity="0.4"/><circle cx="12" cy="12" r="4"/></svg>
                </div>
                <span class="text-2xl font-extrabold tracking-tight text-midnight-900 dark:text-cream">Life<span class="text-violet">OS</span></span>
            </a>

            <div class="card w-full max-w-md p-6 sm:p-8">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
