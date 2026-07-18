@extends('layouts.app')

@section('app-shell')
<div class="mx-auto flex min-h-screen w-full max-w-6xl flex-col lg:pl-60"
     x-data="{ init() { var s=localStorage.getItem('theme'); document.documentElement.classList.toggle('dark',s?s==='dark':true) }, themeToggle() { const d = document.documentElement.classList.toggle('dark'); localStorage.setItem('theme', d ? 'dark' : 'light'); } }">

    <!-- Top bar -->
    <header class="sticky top-0 z-30 border-b border-outline-variant/40 bg-cream/80 backdrop-blur-md dark:border-white/10 dark:bg-midnight-950/80">
        <div class="mx-auto flex max-w-5xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-2">
                <div class="grid h-9 w-9 place-items-center rounded-2xl bg-gradient-to-br from-primary-container to-violet text-white shadow-lg shadow-violet/30">
                    <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
                </div>
                <span class="text-lg font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">Celes<span class="text-violet">tial</span></span>
            </div>
            <div class="flex items-center gap-1">
                <button @click="themeToggle()" class="grid h-10 w-10 place-items-center rounded-xl text-on-surface-variant hover:bg-on-surface/5 dark:text-inverse-on-surface/70 dark:hover:bg-white/10" aria-label="Toggle theme">
                    <svg x-show="!document.documentElement.classList.contains('dark')" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                    <svg x-show="document.documentElement.classList.contains('dark')" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                </button>
                <a href="{{ route('profile') }}" wire:navigate class="grid h-10 w-10 place-items-center rounded-xl text-on-surface-variant hover:bg-on-surface/5 dark:text-inverse-on-surface/70 dark:hover:bg-white/10" aria-label="Profile">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                </a>
            </div>
        </div>
    </header>

    <!-- Page content -->
    <main class="flex-1 px-4 pb-28 pt-4 sm:pb-10">
        <h1 class="mb-5 text-3xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">Profile</h1>

        <div class="card mb-5 p-4">
            <livewire:profile.update-profile-information-form />
        </div>

        <div class="card mb-5 p-4">
            <livewire:profile.update-password-form />
        </div>

        <div class="card mb-5 p-4">
            <livewire:profile.delete-user-form />
        </div>
    </main>

    <!-- Bottom navigation (mobile-first) -->
    <nav class="fixed inset-x-0 bottom-0 z-40 border-t border-outline-variant/40 bg-cream/90 backdrop-blur-xl dark:border-white/10 dark:bg-midnight-950/90 safe-bottom lg:hidden"
         x-data="{ items: [
            { href: '{{ route('home') }}', label: 'Today', icon: 'home', active: '{{ request()->routeIs('home') }}' },
            { href: '{{ route('life') }}', label: 'Life', icon: 'target', active: '{{ request()->routeIs('life') }}' },
            { href: '{{ route('focus') }}', label: 'Focus', icon: 'timer', active: '{{ request()->routeIs('focus') }}' },
            { href: '{{ route('discovery') }}', label: 'Grow', icon: 'compass', active: '{{ request()->routeIs('discovery') }}' },
            { href: '{{ route('chat') }}', label: 'AI', icon: 'sparkles', active: '{{ request()->routeIs('chat') }}' },
         ] }">
        <div class="mx-auto flex max-w-5xl items-stretch justify-around px-2">
            <template x-for="item in items" :key="item.label">
                <a :href="item.href" wire:navigate
                   class="nav-pill flex-1"
                   :class="item.active ? 'text-violet dark:text-violet-light' : 'text-on-surface-variant/50 dark:text-inverse-on-surface/40'">
                    <span class="grid h-6 w-6 place-items-center">
                        <template x-if="item.icon === 'home'"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg></template>
                        <template x-if="item.icon === 'target'"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/></svg></template>
                        <template x-if="item.icon === 'timer'"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 13V9M9 2h6"/></svg></template>
                        <template x-if="item.icon === 'compass'"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2z"/></svg></template>
                        <template x-if="item.icon === 'sparkles'"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6.3 6.3 2.4 2.4M15.3 15.3l2.4 2.4M17.7 6.3l-2.4 2.4M8.7 15.3l-2.4 2.4"/></svg></template>
                    </span>
                    <span x-text="item.label"></span>
                </a>
            </template>
        </div>
    </nav>

    <!-- Desktop sidebar nav -->
    <aside class="fixed left-0 top-0 z-40 hidden h-full w-60 flex-col border-r border-outline-variant/40 bg-surface-container-low/70 px-4 py-6 dark:border-white/10 dark:bg-midnight-900/70 lg:flex"
           x-data="{ items: [
            { href: '{{ route('home') }}', label: 'Today', icon: 'home', active: '{{ request()->routeIs('home') }}' },
            { href: '{{ route('life') }}', label: 'My Life', icon: 'target', active: '{{ request()->routeIs('life') }}' },
            { href: '{{ route('focus') }}', label: 'Focus', icon: 'timer', active: '{{ request()->routeIs('focus') }}' },
            { href: '{{ route('discovery') }}', label: 'Discovery', icon: 'compass', active: '{{ request()->routeIs('discovery') }}' },
            { href: '{{ route('chat') }}', label: 'AI Chat', icon: 'sparkles', active: '{{ request()->routeIs('chat') }}' },
            { href: '{{ route('settings') }}', label: 'Settings', icon: 'cog', active: '{{ request()->routeIs('settings') }}' },
         ] }">
        <div class="mb-8 flex items-center gap-2 px-2">
            <div class="grid h-9 w-9 place-items-center rounded-2xl bg-gradient-to-br from-primary-container to-violet text-white shadow-lg shadow-violet/30">
                <svg viewBox="0 0 24 24" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
            </div>
            <span class="text-xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">Celes<span class="text-violet">tial</span></span>
        </div>
        <nav class="flex flex-col gap-1">
            <template x-for="item in items" :key="item.label">
                <a :href="item.href" wire:navigate
                   class="flex items-center gap-3 rounded-xl px-3 py-3 text-sm font-semibold transition"
                   :class="item.active ? 'bg-violet/10 text-violet dark:text-violet-light' : 'text-on-surface-variant/60 hover:bg-on-surface/5 dark:text-inverse-on-surface/50 dark:hover:bg-white/5'">
                    <span class="grid h-6 w-6 place-items-center">
                        <template x-if="item.icon === 'home'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/></svg></template>
                        <template x-if="item.icon === 'target'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/></svg></template>
                        <template x-if="item.icon === 'timer'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 13V9M9 2h6"/></svg></template>
                        <template x-if="item.icon === 'compass'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="m15.5 8.5-2 5-5 2 2-5 5-2z"/></svg></template>
                        <template x-if="item.icon === 'sparkles'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6.3 6.3 2.4 2.4M15.3 15.3l2.4 2.4M17.7 6.3l-2.4 2.4M8.7 15.3l-2.4 2.4"/></svg></template>
                        <template x-if="item.icon === 'cog'"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg></template>
                    </span>
                    <span x-text="item.label"></span>
                </a>
            </template>
        </nav>

        <!-- Rocket illustration + theme toggle + logout -->
        <div class="mt-auto flex flex-col gap-4">
            <!-- Rocket -->
            <div class="flex items-center justify-center px-2">
                <svg viewBox="0 0 160 80" class="h-16 w-32 text-accent-light" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <linearGradient id="rocket-grad-p" x1="0" y1="0" x2="1" y2="1">
                            <stop offset="0%" stop-color="#63b3ed"/>
                            <stop offset="100%" stop-color="#3182ce"/>
                        </linearGradient>
                    </defs>
                    <ellipse cx="70" cy="48" rx="10" ry="18" fill="url(#rocket-grad-p)" opacity="0.25"/>
                    <path d="M70 12 C70 12 62 28 62 42 C62 50 65.6 56 70 56 C74.4 56 78 50 78 42 C78 28 70 12 70 12Z" fill="url(#rocket-grad-p)"/>
                    <circle cx="70" cy="36" r="5" fill="white" opacity="0.8"/>
                    <circle cx="70" cy="36" r="3.5" fill="#3182ce" opacity="0.3"/>
                    <path d="M62 48 L54 62 L62 58Z" fill="#63b3ed" opacity="0.7"/>
                    <path d="M78 48 L86 62 L78 58Z" fill="#63b3ed" opacity="0.7"/>
                    <path d="M66 54 C66 62 64 68 70 72 C76 68 74 62 74 54" fill="#fbbf24" opacity="0.8"/>
                    <path d="M68 54 C68 60 66 64 70 67 C74 64 72 60 72 54" fill="#f97316" opacity="0.6"/>
                    <circle cx="32" cy="18" r="1.2" fill="#63b3ed" opacity="0.6"/>
                    <circle cx="105" cy="24" r="1" fill="#63b3ed" opacity="0.5"/>
                    <circle cx="42" cy="32" r="0.8" fill="#63b3ed" opacity="0.4"/>
                    <circle cx="95" cy="16" r="1.5" fill="#63b3ed" opacity="0.7"/>
                    <circle cx="120" cy="44" r="0.9" fill="#63b3ed" opacity="0.5"/>
                </svg>
            </div>

            <div class="flex items-center justify-between px-2 text-sm text-on-surface-variant/50 dark:text-inverse-on-surface/40">
                <div class="flex items-center gap-2">
                    <button @click="themeToggle()" class="grid h-9 w-9 place-items-center rounded-xl hover:bg-on-surface/5 dark:hover:bg-white/10" aria-label="Toggle theme">
                        <svg x-show="!document.documentElement.classList.contains('dark')" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                        <svg x-show="document.documentElement.classList.contains('dark')" x-cloak class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                    </button>
                    <span x-text="document.documentElement.classList.contains('dark') ? 'Dark' : 'Light'"></span>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="grid h-9 w-9 place-items-center rounded-xl text-red-500 hover:bg-red-500/5 dark:text-red-500/40 dark:hover:bg-red-500/20" aria-label="Logout">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <!-- Ambient sound mini player -->
    <div x-data x-show="$store.ambientSound.sound" x-cloak x-transition class="fixed inset-x-0 bottom-[70px] z-30 flex justify-center lg:bottom-6">
        <div class="flex items-center gap-3 rounded-2xl bg-midnight-900/90 px-5 py-3 shadow-2xl backdrop-blur-xl dark:bg-midnight-800/90">
            <button @click="$store.ambientSound.stop()" class="grid h-9 w-9 place-items-center rounded-full bg-white/10 text-inverse-on-surface hover:bg-white/20" aria-label="Stop ambient sound">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
            </button>
            <span class="flex items-center gap-2 text-sm font-medium text-inverse-on-surface/80">
                <span class="inline-block h-2 w-2 rounded-full bg-violet animate-pulse"></span>
                <span x-text="$store.ambientSound.labels[$store.ambientSound.sound] || $store.ambientSound.sound"></span>
            </span>
        </div>
    </div>
</div>
@endsection
