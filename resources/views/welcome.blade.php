@extends('layouts.app')

@section('app-shell')
<div class="relative flex min-h-screen flex-col items-center justify-center overflow-hidden bg-midnight-950 px-6 text-inverse-on-surface">
    <div class="pointer-events-none absolute -top-32 left-1/2 h-72 w-72 -translate-x-1/2 rounded-full bg-violet/30 blur-3xl"></div>
    <div class="pointer-events-none absolute bottom-0 right-0 h-72 w-72 rounded-full bg-accent-light/20 blur-3xl"></div>

    <div class="relative z-10 flex flex-col items-center text-center">
        <div class="mb-6 grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-primary-container to-violet text-white shadow-2xl shadow-violet/40">
            <svg viewBox="0 0 24 24" class="h-9 w-9" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
        </div>
        <h1 class="text-5xl font-extrabold tracking-tight sm:text-6xl">Celes<span class="text-violet-light">tial</span></h1>
        <p class="mt-4 max-w-md text-balance text-lg text-inverse-on-surface/70">
            Track your productivity, reach your goals, and stay focused — all in one calm, celestial space.
        </p>

        <div class="mt-10 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('register') }}" class="btn-primary px-8 py-4 text-base">Get started</a>
            <a href="{{ route('login') }}" class="btn-ghost px-8 py-4 text-base text-inverse-on-surface/80">Log in</a>
        </div>

        <div class="mt-16 grid w-full max-w-lg grid-cols-2 gap-3 text-left sm:grid-cols-4">
            <div class="rounded-2xl bg-white/10 p-4 backdrop-blur"><div class="text-2xl">✅</div><p class="mt-1 text-xs font-medium text-inverse-on-surface/60">Tasks & Goals</p></div>
            <div class="rounded-2xl bg-white/10 p-4 backdrop-blur"><div class="text-2xl">⏳</div><p class="mt-1 text-xs font-medium text-inverse-on-surface/60">Focus Timer</p></div>
            <div class="rounded-2xl bg-white/10 p-4 backdrop-blur"><div class="text-2xl">📚</div><p class="mt-1 text-xs font-medium text-inverse-on-surface/60">Discovery</p></div>
            <div class="rounded-2xl bg-white/10 p-4 backdrop-blur"><div class="text-2xl">✨</div><p class="mt-1 text-xs font-medium text-inverse-on-surface/60">AI Chat</p></div>
        </div>
    </div>
</div>
@endsection
