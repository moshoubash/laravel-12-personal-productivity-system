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
                    var dark = localStorage.getItem('theme') ? localStorage.getItem('theme') === 'dark' : true;
                    if (dark) document.documentElement.classList.add('dark');
                } catch (e) {}
            })();
        </script>
    </head>
    <body class="font-sans antialiased">
        {{ $slot }}
    </body>
</html>
