<?php

use App\Models\PomodoroSession;
use App\Models\FocusStreak;
use App\Models\ReadingItem;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public int $focusMinutes = 25;
    public int $breakMinutes = 5;
    public int $longBreakMinutes = 15;
    public ?int $taskId = null;
    public ?int $readingItemId = null;
    public ?int $activeSessionId = null;

    public function tasks()
    {
        return auth()->user()->tasks()->whereNull('parent_id')->where('is_done', false)->orderBy('priority')->get();
    }

    public function readingItems()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_saved', true)
            ->orderByDesc('created_at')
            ->get();
    }

    public function todayStats(): array
    {
        $today = Carbon::today();
        $userId = auth()->id();

        $todayStreak = FocusStreak::firstOrNew(
            ['user_id' => $userId, 'date' => $today],
            ['focus_seconds' => 0, 'sessions_count' => 0]
        );

        $sessions = auth()->user()->pomodoroSessions()
            ->whereDate('started_at', $today)
            ->where('type', 'focus')
            ->where('completed', true)
            ->count();

        // Build full 7-day window (oldest -> today)
        $startOfWeek = $today->copy()->subDays(6);
        $records = FocusStreak::where('user_id', $userId)
            ->whereBetween('date', [$startOfWeek, $today])
            ->get()
            ->keyBy(fn ($s) => $s->date->toDateString());

        $week = collect(range(0, 6))->map(function ($offset) use ($startOfWeek, $records, $today) {
            $date = $startOfWeek->copy()->addDays($offset);
            $record = $records->get($date->toDateString());
            return [
                'label' => $date->format('D'),
                'minutes' => $record ? (int) round($record->focus_seconds / 60) : 0,
                'isToday' => $date->isSameDay($today),
            ];
        });

        // Calculate consecutive focus streak days
        $allDates = FocusStreak::where('user_id', $userId)
            ->where('focus_seconds', '>', 0)
            ->orderByDesc('date')
            ->pluck('date')
            ->map(fn ($d) => $d->toDateString())
            ->flip();

        $streakDays = 0;
        $cursor = $allDates->has($today->toDateString()) ? $today->copy() : $today->copy()->subDay();
        while ($allDates->has($cursor->toDateString())) {
            $streakDays++;
            $cursor->subDay();
        }

        return [
            'minutes' => (int) round($todayStreak->focus_seconds / 60),
            'sessions' => $sessions,
            'streakDays' => $streakDays,
            'week' => $week,
            'weekTotal' => $week->sum('minutes'),
        ];
    }

    public function startSession(string $type, int $duration): void
    {
        $session = PomodoroSession::create([
            'user_id' => auth()->id(),
            'task_id' => $this->taskId,
            'reading_item_id' => $this->readingItemId,
            'type' => $type,
            'duration_seconds' => $duration,
            'completed' => false,
            'started_at' => now(),
        ]);

        $this->activeSessionId = $session->id;
    }

    public function completeSession(string $type, int $duration): void
    {
        $userId = auth()->id();

        if ($this->activeSessionId) {
            PomodoroSession::where('id', $this->activeSessionId)
                ->where('user_id', $userId)
                ->update([
                    'completed' => true,
                    'ended_at' => now(),
                ]);
            $this->activeSessionId = null;
        } else {
            PomodoroSession::create([
                'user_id' => $userId,
                'task_id' => $this->taskId,
                'reading_item_id' => $this->readingItemId,
                'type' => $type,
                'duration_seconds' => $duration,
                'completed' => true,
                'started_at' => now()->subSeconds($duration),
                'ended_at' => now(),
            ]);
        }

        if ($type === 'focus') {
            $today = Carbon::today();
            $streak = FocusStreak::firstOrCreate(
                ['user_id' => $userId, 'date' => $today],
                ['focus_seconds' => 0, 'sessions_count' => 0]
            );
            $streak->increment('focus_seconds', $duration);
            $streak->increment('sessions_count');
        }
    }

    public function with(): array
    {
        return [
            'tasks' => $this->tasks(),
            'readingItems' => $this->readingItems(),
            'stats' => $this->todayStats(),
        ];
    }
}; ?>

<div x-data="pomodoro({
        tasks: {{ Js::from($tasks->map(fn ($t) => ['id' => $t->id, 'title' => $t->title])) }},
        readingItems: {{ Js::from($readingItems->map(fn ($r) => ['id' => $r->id, 'title' => $r->title])) }}
     })"
     x-init="init()"
     wire:ignore.self
     class="relative rounded-3xl transition-all duration-700"
     :class="bgKey !== 'none' ? 'overflow-hidden p-4 sm:p-6 shadow-2xl ring-1 ring-black/5 dark:ring-white/10' : ''">

    <!-- Dynamic Background Base Layer -->
    <div x-show="bgKey !== 'none'" x-cloak
         class="pointer-events-none absolute inset-0 transition-all duration-700 ease-in-out"
         :class="bg(bgKey).type === 'image' ? 'bg-kenburns' : ''"
         :style="bg(bgKey).type === 'image' ? { backgroundImage: 'url(' + bg(bgKey).url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : (bg(bgKey).type === 'gradient' ? { background: bg(bgKey).url } : {})">
    </div>

    <!-- Dynamic Animated Overlay Layers -->
    <div class="pointer-events-none absolute inset-0 bg-gradient-animated opacity-70 transition-opacity duration-500" x-show="bgKey === 'gradient'" x-cloak></div>
    <div class="pointer-events-none absolute inset-0 rain-animation opacity-40 transition-opacity duration-500" x-show="bgKey === 'rain'" x-cloak></div>
    <div class="pointer-events-none absolute inset-0 stars-animation opacity-60 transition-opacity duration-500" x-show="bgKey === 'night'" x-cloak></div>
    <div class="pointer-events-none absolute inset-0 aurora-animation opacity-50 transition-opacity duration-500" x-show="bgKey === 'aurora'" x-cloak></div>
    <div class="pointer-events-none absolute inset-0 fireplace-animation opacity-40 transition-opacity duration-500" x-show="bgKey === 'fireplace'" x-cloak></div>

    <!-- Readability Overlay when background active -->
    <div class="pointer-events-none absolute inset-0 bg-cream/80 backdrop-blur-[3px] transition-all duration-500 dark:bg-midnight-950/80"
         x-show="bgKey !== 'none'" x-cloak></div>

    <div class="relative z-10 space-y-5">
        <!-- Header -->
        <header class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">Focus</h1>
                <p class="text-sm text-on-surface-variant/70 dark:text-inverse-on-surface/60">Deep work, one intentional session at a time.</p>
            </div>
            <div class="flex items-center gap-2">
                <button @click="openFullscreen(false)" class="btn-soft px-4 py-2.5 text-sm">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                    Zen mode
                </button>
            </div>
        </header>

        <!-- Completion Toast -->
        <div x-show="justCompleted" x-cloak x-transition
             class="flex items-center justify-between gap-3 rounded-2xl border border-teal/30 bg-teal/10 px-4 py-3 text-sm font-medium text-teal dark:bg-teal/15">
            <div class="flex items-center gap-2.5">
                <span class="grid h-7 w-7 place-items-center rounded-full bg-teal/20 text-teal">✓</span>
                <span x-text="completionMessage"></span>
            </div>
            <button @click="justCompleted = false" class="rounded-lg p-1 hover:bg-teal/15" aria-label="Dismiss">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>

        <!-- Main Bento Grid -->
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12 lg:items-start">

            <!-- Left Column: Timer Studio -->
            <section class="card lg:col-span-7 flex flex-col items-center p-6 sm:p-8 backdrop-blur-md bg-white/85 dark:bg-midnight-850/85">
                <!-- Mode Switcher -->
                <div class="inline-flex rounded-full bg-black/5 p-1 dark:bg-white/5">
                    <template x-for="mode in ['focus', 'short', 'long']" :key="mode">
                        <button @click="setMode(mode)"
                                class="rounded-full px-4 py-2 text-xs sm:text-sm font-semibold transition"
                                :class="mode === current
                                    ? (mode === 'focus' ? 'bg-violet text-white shadow-sm' : (mode === 'short' ? 'bg-teal text-white shadow-sm' : 'bg-amber text-white shadow-sm'))
                                    : 'text-on-surface-variant/60 hover:text-on-surface dark:text-inverse-on-surface/50 dark:hover:text-inverse-on-surface'"
                                x-text="modeLabel(mode)"></button>
                    </template>
                </div>

                <!-- Circular Timer Ring -->
                <div class="relative my-7 grid h-60 w-60 sm:h-64 sm:w-64 place-items-center rounded-full transition-colors duration-500"
                     :class="current === 'focus' ? 'bg-violet/[0.06]' : (current === 'short' ? 'bg-teal/[0.06]' : 'bg-amber/[0.06]')">
                    <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="currentColor"
                                class="text-black/[0.06] dark:text-white/[0.07]" stroke-width="5"/>
                        <circle cx="50" cy="50" r="45" fill="none"
                                :stroke="modeColor(current)"
                                stroke-width="5" stroke-linecap="round"
                                :stroke-dasharray="282.74"
                                :stroke-dashoffset="282.74 - (282.74 * progress / 100)"
                                class="transition-all duration-300 ease-out"/>
                    </svg>
                    <div class="text-center">
                        <p class="font-mono text-5xl sm:text-6xl font-extrabold tracking-tight tabular-nums" x-text="display"></p>
                        <p class="mt-1.5 text-xs font-semibold uppercase tracking-widest"
                           :class="current === 'focus' ? 'text-violet dark:text-violet-light' : (current === 'short' ? 'text-teal' : 'text-amber')"
                           x-text="running ? (current === 'focus' ? 'Focusing' : 'Resting') : modeLabel(current)"></p>
                    </div>
                </div>

                <!-- Sequence Progress Dots -->
                <div class="mb-5 flex items-center justify-center gap-1.5" x-show="useSequence && sequence.length > 1" x-cloak>
                    <template x-for="(step, i) in sequence" :key="i">
                        <span class="h-2 rounded-full transition-all"
                              :title="modeLabel(step.type) + ' · ' + Math.round(step.duration / 60) + 'm'"
                              :class="i === sequenceIndex ? 'w-6 bg-violet' : (i < sequenceIndex ? 'w-2 bg-violet/40' : 'w-2 bg-black/15 dark:bg-white/15')"></span>
                    </template>
                </div>

                <!-- Quick Duration Presets (when paused & not in sequence) -->
                <div class="mb-6 flex flex-wrap items-center justify-center gap-1.5" x-show="!running && !useSequence">
                    <template x-for="mins in presetDurations()" :key="mins">
                        <button @click="setCustomMinutes(mins)"
                                class="rounded-full px-3 py-1 text-xs font-semibold transition"
                                :class="Math.round(total / 60) === mins
                                    ? 'bg-violet/15 text-violet dark:bg-violet/25 dark:text-violet-light ring-1 ring-violet/30'
                                    : 'bg-black/5 text-on-surface-variant/60 hover:bg-black/10 dark:bg-white/5 dark:text-inverse-on-surface/50 dark:hover:bg-white/10'"
                                x-text="mins + 'm'"></button>
                    </template>
                </div>

                <!-- Primary Controls -->
                <div class="flex items-center justify-center gap-3">
                    <button x-show="!running" @click="start()" class="btn-primary px-8 py-3.5 text-base">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                        <span x-text="remaining < total && remaining > 0 ? 'Resume' : 'Start'"></span>
                    </button>
                    <button x-show="running" x-cloak @click="pause()" class="btn-primary px-8 py-3.5 text-base">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                        Pause
                    </button>
                    <button @click="reset()" class="btn-ghost px-3.5 py-3.5" title="Reset timer" aria-label="Reset timer">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>
                    </button>
                    <button @click="openFullscreen(true)" class="btn-ghost px-3.5 py-3.5" title="Distraction-free Zen mode" aria-label="Distraction-free Zen mode">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
                    </button>
                </div>

                <!-- Focus Target Selectors -->
                @if ($tasks->count() || $readingItems->count())
                    <div class="mt-7 w-full border-t border-black/5 pt-5 dark:border-white/10">
                        <div class="grid grid-cols-1 gap-3 {{ $tasks->count() && $readingItems->count() ? 'sm:grid-cols-2' : '' }}">
                            @if ($tasks->count())
                                <div>
                                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-on-surface-variant/60 dark:text-inverse-on-surface/50">
                                        <svg class="h-3.5 w-3.5 text-violet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                                        Task
                                    </label>
                                    <select wire:model="taskId" x-model.number="selectedTaskId" class="input py-2.5 text-sm">
                                        <option value="">No task linked</option>
                                        @foreach ($tasks as $t)
                                            <option value="{{ $t->id }}">{{ $t->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            @if ($readingItems->count())
                                <div>
                                    <label class="mb-1.5 flex items-center gap-1.5 text-xs font-semibold text-on-surface-variant/60 dark:text-inverse-on-surface/50">
                                        <svg class="h-3.5 w-3.5 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 3h6a4 4 0 0 1 4 4v14a3 3 0 0 0-3-3H2z"/><path d="M22 3h-6a4 4 0 0 0-4 4v14a3 3 0 0 1 3-3h7z"/></svg>
                                        Reading
                                    </label>
                                    <select wire:model="readingItemId" x-model.number="selectedReadingId" class="input py-2.5 text-sm">
                                        <option value="">No reading linked</option>
                                        @foreach ($readingItems as $ri)
                                            <option value="{{ $ri->id }}">{{ $ri->title }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </section>

            <!-- Right Column: Stats & Studio Controls -->
            <div class="lg:col-span-5 space-y-5">

                <!-- Progress & Week Chart Card -->
                <section class="card p-5 backdrop-blur-md bg-white/85 dark:bg-midnight-850/85">
                    <div class="grid grid-cols-3 gap-2.5">
                        <div class="rounded-2xl bg-black/[0.03] p-3 text-center dark:bg-white/[0.04]">
                            <p class="text-2xl font-extrabold text-violet">{{ $stats['minutes'] }}<span class="text-sm font-semibold">m</span></p>
                            <p class="mt-0.5 text-[11px] font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Today</p>
                        </div>
                        <div class="rounded-2xl bg-black/[0.03] p-3 text-center dark:bg-white/[0.04]">
                            <p class="text-2xl font-extrabold text-teal">{{ $stats['sessions'] }}</p>
                            <p class="mt-0.5 text-[11px] font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Sessions</p>
                        </div>
                        <div class="rounded-2xl bg-black/[0.03] p-3 text-center dark:bg-white/[0.04]">
                            <p class="text-2xl font-extrabold text-amber">{{ $stats['streakDays'] }}<span class="text-sm font-semibold">d</span></p>
                            <p class="mt-0.5 text-[11px] font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Streak</p>
                        </div>
                    </div>

                    <!-- 7-day bar chart -->
                    @php
                        $maxWeekMinutes = max(30, $stats['week']->max('minutes') ?? 30);
                    @endphp
                    <div class="mt-5">
                        <div class="mb-2.5 flex items-center justify-between text-xs">
                            <span class="font-bold uppercase tracking-wider text-on-surface-variant/50 dark:text-inverse-on-surface/40">Last 7 days</span>
                            <span class="font-semibold text-on-surface-variant/70 dark:text-inverse-on-surface/60">{{ $stats['weekTotal'] }}m total</span>
                        </div>
                        <div class="flex items-end justify-between gap-2" style="height: 84px;">
                            @foreach ($stats['week'] as $d)
                                @php
                                    $pct = $d['minutes'] > 0 ? max(12, round(($d['minutes'] / $maxWeekMinutes) * 100)) : 6;
                                @endphp
                                <div class="group flex flex-1 flex-col items-center justify-end gap-1.5 h-full" title="{{ $d['label'] }}: {{ $d['minutes'] }}m">
                                    <div class="w-full rounded-t-lg transition-all {{ $d['isToday'] ? 'bg-gradient-to-t from-violet to-violet-light' : ($d['minutes'] > 0 ? 'bg-violet/45 dark:bg-violet/50' : 'bg-black/10 dark:bg-white/10') }}"
                                         style="height: {{ $pct }}%;"></div>
                                    <span class="text-[10px] font-semibold {{ $d['isToday'] ? 'text-violet dark:text-violet-light' : 'text-on-surface-variant/50 dark:text-inverse-on-surface/40' }}">{{ $d['label'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <!-- Daily review summary -->
                    <p class="mt-4 border-t border-black/5 pt-3 text-xs text-on-surface-variant/70 dark:border-white/10 dark:text-inverse-on-surface/60">
                        @if ($stats['minutes'] > 0 || $stats['sessions'] > 0)
                            Focused <span class="font-bold text-violet">{{ $stats['minutes'] }} min</span> across <span class="font-bold text-teal">{{ $stats['sessions'] }}</span> {{ $stats['sessions'] === 1 ? 'session' : 'sessions' }} today.
                        @else
                            Start a session to build your focus momentum today.
                        @endif
                    </p>
                </section>

                <!-- Studio Controls Card (Tabbed: Soundscape / Scene / Sequence) -->
                <section class="card p-5 backdrop-blur-md bg-white/85 dark:bg-midnight-850/85">
                    <!-- Tabs -->
                    <div class="mb-4 flex rounded-xl bg-black/5 p-1 dark:bg-white/5">
                        <button @click="activeTab = 'sound'"
                                class="flex-1 rounded-lg py-2 text-xs font-semibold transition"
                                :class="activeTab === 'sound' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                            Soundscape
                        </button>
                        <button @click="activeTab = 'scene'"
                                class="flex-1 rounded-lg py-2 text-xs font-semibold transition"
                                :class="activeTab === 'scene' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                            Scene
                        </button>
                        <button @click="activeTab = 'sequence'"
                                class="flex-1 rounded-lg py-2 text-xs font-semibold transition"
                                :class="activeTab === 'sequence' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                            Sequence
                        </button>
                    </div>

                    <!-- Tab 1: Soundscape -->
                    <div x-show="activeTab === 'sound'" class="space-y-3">
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="s in (showAllSounds ? sounds : sounds.slice(0, 6))" :key="s.id">
                                <button @click="toggleSound(s.id)"
                                        class="flex flex-col items-center gap-1.5 rounded-xl p-2.5 text-center transition border"
                                        :class="$store.ambientSound.sound === s.id
                                            ? 'border-violet/40 bg-violet/15 text-violet dark:text-violet-light'
                                            : 'border-transparent bg-black/[0.04] text-on-surface-variant/70 hover:bg-black/[0.08] dark:bg-white/[0.05] dark:text-inverse-on-surface/70 dark:hover:bg-white/10'">
                                    <span class="text-xl" x-text="s.icon"></span>
                                    <span class="text-[11px] font-semibold leading-tight" x-text="s.label"></span>
                                </button>
                            </template>
                        </div>

                        <!-- Volume slider when a sound is playing -->
                        <div x-show="$store.ambientSound.sound" x-cloak class="flex items-center gap-3 rounded-xl bg-violet/10 px-3 py-2">
                            <svg class="h-4 w-4 shrink-0 text-violet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/><path d="M15.54 8.46a5 5 0 0 1 0 7.07"/></svg>
                            <input type="range" min="0" max="100" x-model.number="volume" @input="updateVolume()" class="h-1.5 w-full cursor-pointer accent-violet">
                            <button @click="$store.ambientSound.stop()" class="text-xs font-semibold text-violet hover:underline">Stop</button>
                        </div>

                        <button @click="showAllSounds = !showAllSounds" class="btn-soft w-full py-2 text-xs">
                            <span x-text="showAllSounds ? 'Show fewer sounds' : 'Browse all ' + sounds.length + ' sounds'"></span>
                        </button>
                    </div>

                    <!-- Tab 2: Scene (Dynamic Background) -->
                    <div x-show="activeTab === 'scene'" x-cloak class="space-y-3">
                        <div class="grid grid-cols-3 gap-2">
                            <template x-for="b in (showAllBgs ? bgOptions : bgOptions.slice(0, 6))" :key="b.id">
                                <button @click="setBg(b.id)"
                                        class="flex flex-col items-center justify-center gap-1.5 rounded-xl p-2.5 text-center transition border"
                                        :class="bgKey === b.id
                                            ? 'border-violet/40 bg-violet/15 text-violet dark:text-violet-light font-bold'
                                            : 'border-transparent bg-black/[0.04] text-on-surface-variant/70 hover:bg-black/[0.08] dark:bg-white/[0.05] dark:text-inverse-on-surface/70 dark:hover:bg-white/10'">
                                    <span class="text-xl" x-text="b.icon"></span>
                                    <span class="text-[11px] font-semibold leading-tight" x-text="b.label"></span>
                                </button>
                            </template>
                        </div>
                        <button x-show="bgOptions.length > 6" @click="showAllBgs = !showAllBgs" class="btn-soft w-full py-2 text-xs">
                            <span x-text="showAllBgs ? 'Show fewer scenes' : 'Browse all ' + bgOptions.length + ' scenes'"></span>
                        </button>
                    </div>

                    <!-- Tab 3: Session Sequence -->
                    <div x-show="activeTab === 'sequence'" x-cloak class="space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <p class="text-sm font-semibold">Auto-loop sequence</p>
                                <p class="text-xs text-on-surface-variant/60 dark:text-inverse-on-surface/50">Chain focus &amp; break blocks automatically.</p>
                            </div>
                            <label class="relative inline-flex cursor-pointer items-center">
                                <input type="checkbox" x-model="useSequence" @change="saveSequence(); reset()" class="peer sr-only">
                                <div class="h-5 w-9 rounded-full bg-black/15 after:absolute after:left-[2px] after:top-[2px] after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:bg-violet peer-checked:after:translate-x-full dark:bg-white/15"></div>
                            </label>
                        </div>

                        <div x-show="useSequence" class="space-y-2">
                            <div class="max-h-52 space-y-1.5 overflow-y-auto pr-1">
                                <template x-for="(step, i) in sequence" :key="i">
                                    <div class="flex items-center gap-2 rounded-xl bg-black/[0.04] p-2 dark:bg-white/[0.05]">
                                        <span class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-xs font-bold"
                                              :class="step.type === 'focus' ? 'bg-violet/20 text-violet' : (step.type === 'short' ? 'bg-teal/20 text-teal' : 'bg-amber/20 text-amber')"
                                              x-text="i + 1"></span>
                                        <select x-model="sequence[i].type" @change="saveSequence(); reset()" class="input w-auto py-1 px-2 text-xs">
                                            <option value="focus">Focus</option>
                                            <option value="short">Short break</option>
                                            <option value="long">Long break</option>
                                        </select>
                                        <select x-model.number="sequence[i].duration" @change="saveSequence(); reset()" class="input w-auto py-1 px-2 text-xs">
                                            <template x-for="m in [5,10,15,20,25,30,35,40,45,50,55,60]" :key="m">
                                                <option :value="m * 60" x-text="m + 'm'"></option>
                                            </template>
                                        </select>
                                        <div class="ml-auto flex items-center gap-0.5">
                                            <button @click="moveSequence(i, -1)" x-show="i > 0" class="grid h-7 w-7 place-items-center rounded-lg text-on-surface-variant/50 hover:bg-black/10 dark:text-inverse-on-surface/50 dark:hover:bg-white/10" aria-label="Move up">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 15 12 9 6 15"/></svg>
                                            </button>
                                            <button @click="moveSequence(i, 1)" x-show="i < sequence.length - 1" class="grid h-7 w-7 place-items-center rounded-lg text-on-surface-variant/50 hover:bg-black/10 dark:text-inverse-on-surface/50 dark:hover:bg-white/10" aria-label="Move down">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9 12 15 18 9"/></svg>
                                            </button>
                                            <button @click="removeFromSequence(i)" x-show="sequence.length > 1" class="grid h-7 w-7 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Remove step">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="flex gap-2">
                                <button @click="addToSequence('focus')" class="btn-soft flex-1 py-2 text-xs">+ Focus</button>
                                <button @click="addToSequence('short')" class="btn-soft flex-1 py-2 text-xs">+ Short</button>
                                <button @click="addToSequence('long')" class="btn-soft flex-1 py-2 text-xs">+ Long</button>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>

    <!-- Fullscreen Zen Mode -->
    <template x-teleport="body">
        <div x-show="fullscreen" x-cloak x-transition.opacity
             class="fixed inset-0 z-50 flex flex-col justify-between p-6 text-cream overflow-hidden">
            <!-- Background Layer -->
            <div class="absolute inset-0 transition-all duration-700 ease-in-out"
                 :class="bgKey !== 'none' && bg(bgKey).type === 'image' ? 'bg-kenburns' : ''"
                 :style="bg(bgKey).type === 'image' ? { backgroundImage: 'url(' + bg(bgKey).url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : (bg(bgKey).type === 'gradient' ? { background: bg(bgKey).url } : { background: '#0a1628' })">
            </div>
            <div class="pointer-events-none absolute inset-0 bg-gradient-animated opacity-70" x-show="bgKey === 'gradient'"></div>
            <div class="pointer-events-none absolute inset-0 rain-animation opacity-40" x-show="bgKey === 'rain'"></div>
            <div class="pointer-events-none absolute inset-0 stars-animation opacity-60" x-show="bgKey === 'night'"></div>
            <div class="pointer-events-none absolute inset-0 aurora-animation opacity-50" x-show="bgKey === 'aurora'"></div>
            <div class="pointer-events-none absolute inset-0 fireplace-animation opacity-40" x-show="bgKey === 'fireplace'"></div>
            <div class="pointer-events-none absolute inset-0 bg-midnight-950/60" x-show="bg(bgKey).type !== 'none'"></div>

            <!-- Top Bar -->
            <div class="relative z-10 mx-auto flex w-full max-w-3xl items-center justify-between">
                <span class="rounded-full bg-white/10 px-3.5 py-1.5 text-xs font-semibold uppercase tracking-widest text-cream/80 backdrop-blur-md"
                      x-text="modeLabel(current)"></span>
                <button @click="closeFullscreen()" class="grid h-10 w-10 place-items-center rounded-full bg-white/10 text-cream/80 backdrop-blur-md transition hover:bg-white/20" aria-label="Exit Zen mode">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Center Timer -->
            <div class="relative z-10 mx-auto flex flex-col items-center text-center">
                <div class="relative grid h-72 w-72 sm:h-80 sm:w-80 place-items-center rounded-full bg-white/[0.04] backdrop-blur-sm">
                    <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="45" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="4.5"/>
                        <circle cx="50" cy="50" r="45" fill="none" :stroke="modeColor(current)" stroke-width="4.5" stroke-linecap="round"
                                :stroke-dasharray="282.74" :stroke-dashoffset="282.74 - (282.74 * progress / 100)"
                                class="transition-all duration-300 ease-out"/>
                    </svg>
                    <div>
                        <p class="font-mono text-6xl sm:text-7xl font-extrabold tracking-tight tabular-nums" x-text="display"></p>
                        <p class="mt-2 text-xs font-semibold uppercase tracking-widest text-cream/60"
                           x-text="running ? (current === 'focus' ? 'Stay present' : 'Take a breather') : 'Paused'"></p>
                    </div>
                </div>

                <!-- Selected Task / Reading -->
                <div class="mt-5 space-y-1 text-sm" x-show="!focusOnly && (selectedTaskTitle() || selectedReadingTitle())" x-cloak>
                    <p x-show="selectedTaskTitle()" class="text-cream/70">
                        Task: <span class="font-semibold text-cream" x-text="selectedTaskTitle()"></span>
                    </p>
                    <p x-show="selectedReadingTitle()" class="text-cream/70">
                        Reading: <span class="font-semibold text-cream" x-text="selectedReadingTitle()"></span>
                    </p>
                </div>

                <!-- Controls -->
                <div class="mt-8 flex items-center gap-4">
                    <button x-show="!running" @click="start()" class="grid h-16 w-16 place-items-center rounded-full bg-violet text-white shadow-2xl shadow-violet/40 transition hover:bg-violet-light active:scale-95" aria-label="Start">
                        <svg class="h-7 w-7 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    </button>
                    <button x-show="running" x-cloak @click="pause()" class="grid h-16 w-16 place-items-center rounded-full bg-violet text-white shadow-2xl shadow-violet/40 transition hover:bg-violet-light active:scale-95" aria-label="Pause">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                    </button>
                    <button @click="reset()" class="grid h-12 w-12 place-items-center rounded-full bg-white/10 text-cream/80 backdrop-blur-md transition hover:bg-white/20" aria-label="Reset">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>
                    </button>
                </div>
            </div>

            <!-- Bottom Compact Dock (Sound & Scene Popovers) -->
            <div class="relative z-10 mx-auto w-full max-w-md">
                <!-- Sound Popover -->
                <div x-show="zenMenu === 'sound'" x-cloak @click.outside="zenMenu = null"
                     class="mb-3 rounded-2xl border border-white/10 bg-midnight-900/90 p-3 backdrop-blur-xl shadow-2xl">
                    <div class="mb-2 flex items-center justify-between px-1">
                        <span class="text-xs font-semibold uppercase tracking-wider text-cream/60">Soundscape</span>
                        <button x-show="$store.ambientSound.sound" @click="$store.ambientSound.stop()" class="text-xs text-violet-light hover:underline">Stop</button>
                    </div>
                    <div class="grid max-h-48 grid-cols-4 gap-1.5 overflow-y-auto no-scrollbar">
                        <template x-for="s in sounds" :key="s.id">
                            <button @click="toggleSound(s.id)"
                                    class="flex flex-col items-center gap-1 rounded-xl p-2 text-center transition"
                                    :class="$store.ambientSound.sound === s.id ? 'bg-violet/30 text-white' : 'bg-white/5 text-cream/70 hover:bg-white/10'">
                                <span class="text-lg" x-text="s.icon"></span>
                                <span class="text-[10px] font-medium truncate w-full" x-text="s.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Scene Popover -->
                <div x-show="zenMenu === 'scene'" x-cloak @click.outside="zenMenu = null"
                     class="mb-3 rounded-2xl border border-white/10 bg-midnight-900/90 p-3 backdrop-blur-xl shadow-2xl">
                    <p class="mb-2 px-1 text-xs font-semibold uppercase tracking-wider text-cream/60">Scene</p>
                    <div class="grid max-h-48 grid-cols-3 gap-1.5 overflow-y-auto no-scrollbar">
                        <template x-for="b in bgOptions" :key="b.id">
                            <button @click="setBg(b.id); zenMenu = null"
                                    class="flex items-center gap-1.5 rounded-xl px-2.5 py-2 text-xs font-medium transition"
                                    :class="bgKey === b.id ? 'bg-violet text-white' : 'bg-white/5 text-cream/80 hover:bg-white/10'">
                                <span x-text="b.icon"></span>
                                <span class="truncate" x-text="b.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Dock Buttons -->
                <div class="flex items-center justify-center gap-2">
                    <button @click="zenMenu = zenMenu === 'sound' ? null : 'sound'"
                            class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-semibold text-cream/90 backdrop-blur-md transition hover:bg-white/20">
                        <span>🎵</span>
                        <span x-text="$store.ambientSound.sound ? ($store.ambientSound.labels[$store.ambientSound.sound] || 'Sound on') : 'Soundscape'"></span>
                    </button>
                    <button x-show="!focusOnly" @click="zenMenu = zenMenu === 'scene' ? null : 'scene'"
                            class="flex items-center gap-2 rounded-full bg-white/10 px-4 py-2 text-xs font-semibold text-cream/90 backdrop-blur-md transition hover:bg-white/20">
                        <span x-text="bg(bgKey).icon"></span>
                        <span x-text="bg(bgKey).label"></span>
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
function pomodoro(initial = { tasks: [], readingItems: [] }) {
    return {
        tasks: initial.tasks || [],
        readingItems: initial.readingItems || [],
        selectedTaskId: '',
        selectedReadingId: '',
        current: 'focus',
        running: false,
        remaining: 0,
        total: 0,
        progress: 0,
        display: '25:00',
        timer: null,
        endTime: null,
        fullscreen: false,
        focusOnly: false,
        activeTab: 'sound',
        zenMenu: null,
        showAllSounds: false,
        showAllBgs: false,
        volume: 40,
        justCompleted: false,
        completionMessage: '',
        baseTitle: document.title,
        bgKey: localStorage.getItem('focusBg') || 'none',
        bgOptions: [
            { id:'none', label:'Minimal', icon:'⬜', type:'none', url:null },
            { id:'gradient', label:'Aurora Dark', icon:'🎨', type:'gradient', url:'radial-gradient(circle at 50% 30%, #1a1c3a, #0a0a1a)' },
            { id:'coffee', label:'Coffee shop', icon:'☕', type:'image', url:'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=1920&q=80' },
            { id:'rain', label:'Rain window', icon:'🌧️', type:'image', url:'https://images.unsplash.com/photo-1515694346937-94d85e41e6f0?w=1920&q=80' },
            { id:'forest', label:'Forest', icon:'🌲', type:'image', url:'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1920&q=80' },
            { id:'night', label:'Night sky', icon:'🌌', type:'image', url:'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=1920&q=80' },
            { id:'beach', label:'Beach', icon:'🏖️', type:'image', url:'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&q=80' },
            { id:'mountains', label:'Mountains', icon:'⛰️', type:'image', url:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&q=80' },
            { id:'library', label:'Library', icon:'📚', type:'image', url:'https://images.unsplash.com/photo-1524995997946-a1c2e315a42f?w=1920&q=80' },
            { id:'cafe', label:'Cafe', icon:'🍵', type:'image', url:'https://images.unsplash.com/photo-1554118811-1e0d58224f24?w=1920&q=80' },
            { id:'ocean', label:'Ocean', icon:'🌊', type:'image', url:'https://images.unsplash.com/photo-1505118380757-91f5f5632de0?w=1920&q=80' },
            { id:'lake', label:'Lake', icon:'🏞️', type:'image', url:'https://images.unsplash.com/photo-1472214103451-9374bd1c798e?w=1920&q=80' },
            { id:'aurora', label:'Aurora', icon:'🌠', type:'image', url:'https://images.unsplash.com/photo-1531366936337-7c912a4589a7?w=1920&q=80' },
            { id:'fireplace', label:'Fireplace', icon:'🔥', type:'image', url:'https://images.unsplash.com/photo-1697834158336-705dbfa2cc9a?w=1920&q=80' },
            { id:'waterfall', label:'Waterfall', icon:'💧', type:'image', url:'https://images.unsplash.com/photo-1433086966358-54859d0ed716?w=1920&q=80' },
        ],
        sounds: [
            {id:'rain',icon:'🌧️',label:'Rain'},{id:'coffee_shop',icon:'☕️',label:'Coffee shop'},{id:'lofi',icon:'🎵',label:'Lo-fi'},
            {id:'bonfire',icon:'🔥',label:'Bonfire'},{id:'spring_forest',icon:'🌲',label:'Forest'},{id:'crickets',icon:'🦗',label:'Crickets'},
            {id:'arcade',icon:'🕹️',label:'Arcade'},{id:'convention',icon:'🏛️',label:'Convention'},{id:'factory',icon:'🏭',label:'Factory'},
            {id:'barn',icon:'🐔',label:'Barn'},{id:'jungle_day',icon:'🌴',label:'Jungle'},{id:'jungle_night',icon:'🌙',label:'Jungle night'},
            {id:'jungle_rapids',icon:'🌊',label:'Rapids'},{id:'kids_playing',icon:'👶',label:'Kids'},{id:'kids_night',icon:'🌃',label:'Kids night'},
            {id:'lake_wind',icon:'🌬️',label:'Lake wind'},{id:'laundromat',icon:'🧺',label:'Laundromat'},{id:'highway',icon:'🛣️',label:'Highway'},
            {id:'dog_barking',icon:'🐕',label:'Dog'},{id:'farm',icon:'🚜',label:'Farm'},{id:'farm_traffic',icon:'🚜',label:'Farm traffic'},
            {id:'dog_outdoor',icon:'🐕',label:'Dog outdoor'},{id:'whirr',icon:'🌀',label:'Whirr'},{id:'retail',icon:'🛒',label:'Retail'},
            {id:'outdoor_gathering',icon:'🧑‍🤝‍🧑',label:'Gathering'},{id:'marketplace',icon:'🏪',label:'Marketplace'},{id:'subway',icon:'🚇',label:'Subway'},
            {id:'beach_parking',icon:'🏖️',label:'Beach'},{id:'swoosh',icon:'💨',label:'Swoosh'},{id:'truck_beeping',icon:'🚛',label:'Truck'},
            {id:'warm_afternoon',icon:'☀️',label:'Afternoon'},{id:'warm_evening',icon:'🌅',label:'Evening'},{id:'outdoor_event',icon:'🎪',label:'Event'},
        ],
        durations: {
            focus: {{ $focusMinutes * 60 }},
            short: {{ $breakMinutes * 60 }},
            long: {{ $longBreakMinutes * 60 }},
        },
        useSequence: localStorage.getItem('focusUseSequence') === 'true',
        sequence: JSON.parse(localStorage.getItem('focusSequence') || 'null'),
        sequenceIndex: 0,
        init() {
            this.bgKey = localStorage.getItem('focusBg') || 'none';
            if (!this.sequence || !this.sequence.length) {
                this.sequence = [
                    {type:'focus', duration:this.durations.focus},
                    {type:'short', duration:this.durations.short},
                    {type:'focus', duration:this.durations.focus},
                    {type:'long', duration:this.durations.long},
                ];
                this.saveSequence();
            }
            this.reset();
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.fullscreen) this.closeFullscreen();
            });
        },
        modeLabel(mode) {
            return mode === 'short' ? 'Short break' : (mode === 'long' ? 'Long break' : 'Focus');
        },
        modeColor(mode) {
            return mode === 'focus' ? '#3182ce' : (mode === 'short' ? '#14b8a6' : '#f59e0b');
        },
        presetDurations() {
            if (this.current === 'focus') return [15, 25, 45, 60];
            if (this.current === 'short') return [5, 10, 15];
            return [15, 20, 30];
        },
        setCustomMinutes(mins) {
            if (this.running) return;
            this.durations[this.current] = mins * 60;
            this.reset();
        },
        selectedTaskTitle() {
            const t = this.tasks.find(item => item.id === Number(this.selectedTaskId));
            return t ? t.title : '';
        },
        selectedReadingTitle() {
            const r = this.readingItems.find(item => item.id === Number(this.selectedReadingId));
            return r ? r.title : '';
        },
        saveSequence() {
            localStorage.setItem('focusSequence', JSON.stringify(this.sequence));
            localStorage.setItem('focusUseSequence', this.useSequence);
        },
        addToSequence(type) {
            const dur = this.durations[type] || 1500;
            this.sequence.push({type, duration: dur});
            this.saveSequence();
        },
        removeFromSequence(i) {
            if (this.sequence.length <= 1) return;
            this.sequence.splice(i, 1);
            if (this.sequenceIndex >= this.sequence.length) this.sequenceIndex = 0;
            this.saveSequence();
            this.reset();
        },
        moveSequence(i, dir) {
            const j = i + dir;
            if (j < 0 || j >= this.sequence.length) return;
            [this.sequence[i], this.sequence[j]] = [this.sequence[j], this.sequence[i]];
            this.saveSequence();
        },
        setBg(key) {
            this.bgKey = key;
            localStorage.setItem('focusBg', key);
        },
        bg(id) {
            return this.bgOptions.find(b => b.id === id) || this.bgOptions[0];
        },
        setMode(mode) {
            this.current = mode;
            if (this.useSequence && this.sequence.length) {
                const idx = this.sequence.findIndex(s => s.type === mode);
                if (idx !== -1) this.sequenceIndex = idx;
            }
            this.reset();
        },
        start() {
            if (this.running) return;
            this.justCompleted = false;
            if (this.remaining <= 0) this.remaining = this.total;
            const isFreshStart = this.remaining === this.total;
            this.running = true;
            this.endTime = Date.now() + (this.remaining * 1000);
            if (isFreshStart) {
                @this.startSession(this.current, this.total);
            }
            this.tick();
            this.timer = setInterval(() => this.tick(), 250);
        },
        tick() {
            if (!this.running || !this.endTime) return;
            const secsLeft = Math.max(0, Math.ceil((this.endTime - Date.now()) / 1000));
            if (secsLeft !== this.remaining) {
                this.remaining = secsLeft;
                this.updateDisplay();
            }
            if (secsLeft <= 0) {
                this.finish();
            }
        },
        pause() {
            this.running = false;
            this.endTime = null;
            clearInterval(this.timer);
            this.timer = null;
            document.title = this.baseTitle;
        },
        reset() {
            this.pause();
            if (this.useSequence && this.sequence.length) {
                const step = this.sequence[this.sequenceIndex] || this.sequence[0];
                this.current = step.type;
                this.total = Number(step.duration);
            } else {
                this.total = this.durations[this.current];
            }
            this.remaining = this.total;
            this.progress = 0;
            this.updateDisplay();
        },
        finish() {
            const finishedMode = this.current;
            const finishedDuration = this.total;
            this.pause();
            this.playChime();
            @this.completeSession(finishedMode, finishedDuration);
            const s = Alpine.store('ambientSound');
            if (s) s.stop();

            this.completionMessage = finishedMode === 'focus'
                ? 'Focus session complete! Time for a well-earned break.'
                : 'Break finished — ready to jump back into focus?';
            this.justCompleted = true;

            if (this.useSequence && this.sequence.length) {
                this.sequenceIndex = (this.sequenceIndex + 1) % this.sequence.length;
            } else {
                this.current = finishedMode === 'focus' ? 'short' : 'focus';
            }
            this.reset();
        },
        updateDisplay() {
            const m = Math.floor(this.remaining / 60);
            const s = this.remaining % 60;
            this.display = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            this.progress = this.total ? (100 - (this.remaining / this.total * 100)) : 0;
            if (this.running) {
                document.title = `${this.display} · ${this.modeLabel(this.current)}`;
            }
        },
        openFullscreen(focusOnly = false) {
            this.focusOnly = focusOnly;
            this.zenMenu = null;
            this.fullscreen = true;
        },
        closeFullscreen() {
            this.zenMenu = null;
            this.fullscreen = false;
        },
        toggleSound(id) {
            const store = Alpine.store('ambientSound');
            if (!store) return;
            store.toggleSound(id);
            if (store.audio) {
                store.audio.volume = this.volume / 100;
            }
        },
        updateVolume() {
            const store = Alpine.store('ambientSound');
            if (store && store.audio) {
                store.audio.volume = this.volume / 100;
            }
        },
        playChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const now = ctx.currentTime;
                [523.25, 659.25, 783.99].forEach((freq, i) => {
                    const osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sine';
                    osc.frequency.setValueAtTime(freq, now + i * 0.14);
                    gain.gain.setValueAtTime(0.001, now + i * 0.14);
                    gain.gain.exponentialRampToValueAtTime(0.15, now + i * 0.14 + 0.03);
                    gain.gain.exponentialRampToValueAtTime(0.001, now + i * 0.14 + 0.55);
                    osc.connect(gain);
                    gain.connect(ctx.destination);
                    osc.start(now + i * 0.14);
                    osc.stop(now + i * 0.14 + 0.6);
                });
            } catch (e) {}
        },
    };
}
</script>
