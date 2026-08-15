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
        $streak = FocusStreak::firstOrNew(['user_id' => auth()->id(), 'date' => $today], ['focus_seconds' => 0, 'sessions_count' => 0]);
        $sessions = auth()->user()->pomodoroSessions()->whereDate('started_at', $today)->where('type', 'focus')->where('completed', true)->count();
        $week = FocusStreak::where('user_id', auth()->id())
            ->whereBetween('date', [$today->copy()->subDays(6), $today])
            ->orderBy('date')->get()->map(fn ($s) => ['label' => $s->date->format('D'), 'minutes' => round($s->focus_seconds / 60)]);

        return [
            'minutes' => round($streak->focus_seconds / 60),
            'sessions' => $sessions,
            'week' => $week,
        ];
    }

    public function startSession(string $type, int $duration): void
    {
        PomodoroSession::create([
            'user_id' => auth()->id(),
            'task_id' => $this->taskId,
            'reading_item_id' => $this->readingItemId,
            'type' => $type,
            'duration_seconds' => $duration,
            'started_at' => now(),
        ]);
    }

    public function completeSession(string $type, int $duration): void
    {
        $today = Carbon::today();
        $streak = FocusStreak::firstOrNew(['user_id' => auth()->id(), 'date' => $today]);
        if ($type === 'focus') {
            $streak->focus_seconds += $duration;
            $streak->sessions_count += 1;
        }
        $streak->save();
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

<div x-data="pomodoro()" x-init="init()" wire:ignore.self
     class="relative min-h-[calc(100vh-6rem)] -mx-4 -mt-4 p-4 sm:p-6 transition-all duration-700 rounded-3xl overflow-hidden"
     :class="bgKey !== 'none' ? 'shadow-2xl ring-1 ring-black/5 dark:ring-white/10' : ''">

    <!-- Dynamic Background Base Layer -->
    <div class="absolute inset-0 transition-all duration-700 ease-in-out pointer-events-none"
         :class="bgKey !== 'none' && bg(bgKey).type === 'image' ? 'bg-kenburns' : ''"
         :style="bg(bgKey).type === 'image' ? { backgroundImage: 'url(' + bg(bgKey).url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : bg(bgKey).type === 'gradient' ? { background: bg(bgKey).url } : {}">
    </div>

    <!-- Dynamic Animated Overlay Layers -->
    <div class="absolute inset-0 bg-gradient-animated opacity-70 pointer-events-none transition-opacity duration-500" x-show="bgKey === 'gradient'"></div>
    <div class="absolute inset-0 rain-animation pointer-events-none opacity-40 transition-opacity duration-500" x-show="bgKey === 'rain'"></div>
    <div class="absolute inset-0 stars-animation pointer-events-none opacity-60 transition-opacity duration-500" x-show="bgKey === 'night'"></div>
    <div class="absolute inset-0 aurora-animation pointer-events-none opacity-50 transition-opacity duration-500" x-show="bgKey === 'aurora'"></div>
    <div class="absolute inset-0 fireplace-animation pointer-events-none opacity-40 transition-opacity duration-500" x-show="bgKey === 'fireplace'"></div>

    <!-- Readability Overlay when background active -->
    <div class="absolute inset-0 bg-cream/75 dark:bg-midnight-950/80 backdrop-blur-[3px] pointer-events-none transition-all duration-500"
         x-show="bgKey !== 'none'"></div>

    <div class="relative z-10">
    <header class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight">Focus</h1>
            <p class="text-midnight-900/50 dark:text-cream/50">Deep work, one timer at a time.</p>
        </div>
        <button wire:click="startSession('focus', {{ $focusMinutes * 60 }})" @click="openFullscreen('focus')" class="btn-primary hidden sm:inline-flex">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v10l4 4"/><circle cx="12" cy="12" r="10"/></svg>
            Focus session
        </button>
    </header>

    <!-- Stats -->
    <div class="mb-5 grid grid-cols-3 gap-3">
        <div class="card p-4 text-center backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
            <p class="text-2xl font-extrabold text-violet">{{ $stats['minutes'] }}<span class="text-base font-medium">m</span></p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Focused today</p>
        </div>
        <div class="card p-4 text-center backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
            <p class="text-2xl font-extrabold text-teal">{{ $stats['sessions'] }}</p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Sessions</p>
        </div>
        <div class="card p-4 text-center backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
            <p class="text-2xl font-extrabold text-amber">🔥</p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Streak</p>
        </div>
    </div>

    <!-- Week chart -->
    <div class="card mb-5 p-4 backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">This week (minutes)</h2>
        <div class="flex items-end justify-between gap-1" style="height: 80px;">
            @foreach ($stats['week'] as $d)
                <div class="flex flex-1 flex-col items-center justify-end gap-1">
                    <div class="w-full rounded-t-lg bg-gradient-to-t from-violet to-violet-light transition-all" :style="'height: ' + ({{ $d['minutes'] }} * 100 / max(30, {{ $stats['week']->max('minutes') ?? 1 }})) + '%'" style="min-height: 4px; height: {{ $d['minutes'] ? max(8, $d['minutes'] * 100 / max(30, $stats['week']->max('minutes') ?? 1)) : 4 }}%"></div>
                    <span class="text-[10px] text-midnight-900/40 dark:text-cream/40">{{ $d['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Timer card -->
    <div class="card mb-5 overflow-hidden p-6 text-center backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <div class="mb-4 inline-flex rounded-full bg-black/5 p-1 dark:bg-white/5" x-show="!fullscreen">
            <template x-for="mode in ['focus','short','long']" :key="mode">
                <button @click="setMode(mode)" class="rounded-full px-4 py-2 text-sm font-semibold capitalize transition"
                        :class="mode === current ? 'bg-violet text-white shadow' : 'text-midnight-900/50 dark:text-cream/50'"
                        x-text="mode === 'short' ? 'Short break' : (mode === 'long' ? 'Long break' : 'Focus')"></button>
            </template>
        </div>

        <div class="relative mx-auto grid h-56 w-56 place-items-center rounded-full" :class="current === 'focus' ? 'bg-violet/10' : 'bg-teal/10'">
            <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="46" fill="none" stroke="currentColor" class="text-black/5 dark:text-white/5" stroke-width="6"/>
                <circle cx="50" cy="50" r="46" fill="none" :stroke="current === 'focus' ? '#3182ce' : '#14b8a6'" stroke-width="6" stroke-linecap="round"
                        :stroke-dasharray="289" :stroke-dashoffset="289 - (289 * progress / 100)" class="transition-all duration-300"/>
            </svg>
            <div>
                <p class="font-mono text-5xl font-extrabold tabular-nums" x-text="display"></p>
                <p class="mt-1 text-sm font-medium capitalize" :class="current === 'focus' ? 'text-violet' : 'text-teal'" x-text="current === 'short' ? 'Short break' : (current === 'long' ? 'Long break' : 'Focus')"></p>
            </div>
        </div>

        <div class="mt-4 flex items-center justify-center gap-1.5" x-show="useSequence && sequence.length > 1">
            <template x-for="(step, i) in sequence" :key="i">
                <span class="h-2 rounded-full transition-all"
                      :class="i === sequenceIndex ? 'w-5 bg-violet' : 'w-2 bg-black/15 dark:bg-white/15'"></span>
            </template>
        </div>

        <div class="mt-6 flex items-center justify-center gap-3">
            <template x-if="!running">
                <button @click="start(); if (!fullscreen) openFullscreen(current)" class="btn-primary px-8">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                    Start
                </button>
            </template>
            <template x-if="running">
                <button @click="pause()" class="btn-primary px-8">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                    Pause
                </button>
            </template>
            <button @click="reset()" class="btn-ghost px-4">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>
            </button>
            <button @click="openFullscreen(current)" x-show="!fullscreen" class="btn-ghost px-4" aria-label="Fullscreen">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 3H5a2 2 0 0 0-2 2v3M16 3h3a2 2 0 0 1 2 2v3M8 21H5a2 2 0 0 1-2-2v-3M16 21h3a2 2 0 0 0 2-2v-3"/></svg>
            </button>
        </div>

        <div class="mx-auto mt-5 max-w-xs space-y-3" x-show="!fullscreen">
            @if ($tasks->count())
                <div>
                    <label class="mb-1 block text-xs font-medium text-midnight-900/50 dark:text-cream/50">Focusing on a task</label>
                    <select wire:model="taskId" class="input py-2 text-sm">
                        <option value="">No task</option>
                        @foreach ($tasks as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach
                    </select>
                </div>
            @endif
            @if ($readingItems->count())
                <div>
                    <label class="mb-1 block text-xs font-medium text-midnight-900/50 dark:text-cream/50">Reading</label>
                    <select wire:model="readingItemId" class="input py-2 text-sm">
                        <option value="">Nothing</option>
                        @foreach ($readingItems as $ri)
                            <option value="{{ $ri->id }}">{{ $ri->title }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </div>

    <!-- Session sequence -->
    <div class="card mb-5 p-4 backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">Session sequence</h2>
            <label class="relative inline-flex cursor-pointer items-center">
                <input type="checkbox" x-model="useSequence" @change="saveSequence(); reset()" class="peer sr-only">
                <div class="h-5 w-9 rounded-full bg-black/10 after:absolute after:left-[2px] after:top-[2px] after:h-4 after:w-4 after:rounded-full after:bg-white after:transition peer-checked:bg-violet peer-checked:after:translate-x-full dark:bg-white/10"></div>
            </label>
        </div>
        <template x-if="useSequence">
            <div>
                <div class="mb-2 space-y-1.5">
                    <template x-for="(step, i) in sequence" :key="i">
                        <div class="flex items-center gap-2 rounded-xl bg-black/5 p-2 dark:bg-white/5">
                            <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-sm"
                                  :class="step.type === 'focus' ? 'bg-violet/20 text-violet' : step.type === 'short' ? 'bg-teal/20 text-teal' : 'bg-amber/20 text-amber'"
                                  x-text="step.type === 'focus' ? '🧘' : step.type === 'short' ? '☕' : '🎉'"></span>
                            <select x-model="sequence[i].type" @change="saveSequence(); reset()" class="input w-auto py-1.5 text-xs">
                                <option value="focus">Focus</option>
                                <option value="short">Short break</option>
                                <option value="long">Long break</option>
                            </select>
                            <select x-model="sequence[i].duration" @change="saveSequence(); reset()" class="input w-auto py-1.5 text-xs">
                                <template x-for="m in [5,10,15,20,25,30,35,40,45,50,55,60]" :key="m">
                                    <option :value="m * 60" x-text="m + ' min'"></option>
                                </template>
                            </select>
                            <div class="ml-auto flex gap-1">
                                <button @click="moveSequence(i, -1)" x-show="i > 0" class="grid h-7 w-7 place-items-center rounded-lg text-midnight-900/40 hover:bg-black/10 dark:text-cream/40 dark:hover:bg-white/10">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 15 12 9 6 15"/></svg>
                                </button>
                                <button @click="moveSequence(i, 1)" x-show="i < sequence.length - 1" class="grid h-7 w-7 place-items-center rounded-lg text-midnight-900/40 hover:bg-black/10 dark:text-cream/40 dark:hover:bg-white/10">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9 12 15 18 9"/></svg>
                                </button>
                                <button @click="removeFromSequence(i)" x-show="sequence.length > 1" class="grid h-7 w-7 place-items-center rounded-lg text-red-400 hover:bg-red-500/10">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>
                <div class="flex gap-2">
                    <button @click="addToSequence('focus')" class="btn-soft flex-1 py-2 text-xs">+ Focus</button>
                    <button @click="addToSequence('short')" class="btn-soft flex-1 py-2 text-xs">+ Short break</button>
                    <button @click="addToSequence('long')" class="btn-soft flex-1 py-2 text-xs">+ Long break</button>
                </div>
                <p class="mt-2 text-xs text-midnight-900/40 dark:text-cream/40">
                    Current: <span x-text="sequence.length + ' sessions'"></span>
                    <span x-show="sequenceIndex > 0"> · at step <span x-text="sequenceIndex + 1"></span></span>
                    <button @click="sequenceIndex = 0; reset()" class="underline hover:text-violet">Reset</button>
                </p>
            </div>
        </template>
        <p x-show="!useSequence" class="text-xs text-midnight-900/40 dark:text-cream/40">Toggle on to create a custom sequence of focus sessions and breaks that loops automatically.</p>
    </div>

    <!-- Ambient sounds + distraction free -->
    <div class="card mb-5 p-4 backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">Ambient sound</h2>
        <div class="grid grid-cols-3 gap-2">
            <template x-for="s in (showAll ? sounds : sounds.slice(0, 3))" :key="s.id">
                <button @click="toggleSound(s.id)" class="flex flex-col items-center gap-1 rounded-xl p-3 transition"
                        :class="$store.ambientSound.sound === s.id ? 'bg-violet/15 text-violet' : 'bg-black/5 text-midnight-900/50 dark:bg-white/5 dark:text-cream/50'">
                    <span class="text-2xl" x-text="s.icon"></span>
                    <span class="text-xs font-semibold" x-text="s.label"></span>
                </button>
            </template>
        </div>
        <button x-show="sounds.length > 3" @click="showAll = !showAll" class="btn-soft mt-2 w-full text-sm">
            <span x-text="showAll ? 'Show less' : 'Show all (' + (sounds.length - 3) + ' more)'"></span>
        </button>
        <button @click="openFullscreen(current, true)" class="btn-soft mt-3 w-full">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 3v18M3 12h18"/></svg>
            Distraction-free focus mode
        </button>
    </div>

    <!-- Dynamic backgrounds -->
    <div class="card mb-5 p-4 backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">Dynamic background</h2>
        <div class="grid grid-cols-3 sm:grid-cols-6 gap-2">
            <template x-for="b in (showAllBgs ? bgOptions : bgOptions.slice(0, 6))" :key="b.id">
                <button @click="setBg(b.id)" class="flex flex-col items-center justify-center gap-1 rounded-xl p-3 transition border"
                        :class="bgKey === b.id ? 'bg-violet/15 border-violet/50 text-violet dark:text-violet-light font-bold shadow-sm ring-1 ring-violet/30' : 'bg-black/5 border-transparent text-midnight-900/60 dark:bg-white/5 dark:text-cream/60 hover:bg-black/10 dark:hover:bg-white/10'">
                    <span class="text-2xl" x-text="b.icon"></span>
                    <span class="text-xs font-semibold text-center" x-text="b.label"></span>
                </button>
            </template>
        </div>
        <button x-show="bgOptions.length > 6" @click="showAllBgs = !showAllBgs" class="btn-soft mt-3 w-full text-sm">
            <span x-text="showAllBgs ? 'Show less' : 'Show all (' + (bgOptions.length - 6) + ' more backgrounds)'"></span>
        </button>
    </div>

    <!-- End of day review -->
    <div class="card p-4 backdrop-blur-md bg-white/80 dark:bg-midnight-900/80">
        <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">End-of-day review</h2>
        @if ($stats['minutes'] > 0 || $stats['sessions'] > 0)
            <p class="text-midnight-900/70 dark:text-cream/70">You focused <span class="font-bold text-violet">{{ $stats['minutes'] }} min</span> across <span class="font-bold text-teal">{{ $stats['sessions'] }}</span> session(s) today. Nice work. 🌙</p>
        @else
            <p class="text-midnight-900/50 dark:text-cream/50">Complete a focus session to see your daily review here.</p>
        @endif
    </div>
    </div> <!-- End inner content container -->

    <!-- Fullscreen focus mode -->
    <template x-teleport="body">
        <div x-show="fullscreen" x-cloak
             class="fixed inset-0 z-50 flex flex-col items-center justify-center px-6 text-cream transition-all duration-700 overflow-hidden">
            <!-- Fullscreen Dynamic Background Base Layer -->
            <div class="absolute inset-0 transition-all duration-700 ease-in-out"
                 :class="bgKey !== 'none' && bg(bgKey).type === 'image' ? 'bg-kenburns' : ''"
                 :style="bg(bgKey).type === 'image' ? { backgroundImage: 'url(' + bg(bgKey).url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : bg(bgKey).type === 'gradient' ? { background: bg(bgKey).url } : { background: '#0a0a1a' }">
            </div>

            <!-- Fullscreen Dynamic Animated Layers -->
            <div class="absolute inset-0 bg-gradient-animated opacity-70 pointer-events-none transition-opacity duration-500" x-show="bgKey === 'gradient'"></div>
            <div class="absolute inset-0 rain-animation pointer-events-none opacity-40 transition-opacity duration-500" x-show="bgKey === 'rain'"></div>
            <div class="absolute inset-0 stars-animation pointer-events-none opacity-60 transition-opacity duration-500" x-show="bgKey === 'night'"></div>
            <div class="absolute inset-0 aurora-animation pointer-events-none opacity-50 transition-opacity duration-500" x-show="bgKey === 'aurora'"></div>
            <div class="absolute inset-0 fireplace-animation pointer-events-none opacity-40 transition-opacity duration-500" x-show="bgKey === 'fireplace'"></div>

            <div class="absolute inset-0 bg-midnight-950/60 transition-all duration-500" x-show="bg(bgKey).type !== 'none'"></div>
            <div class="relative z-10 flex flex-col items-center w-full max-w-2xl">
                <button @click="closeFullscreen()" class="self-end grid h-11 w-11 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Exit focus mode">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>

                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-violet-light" x-text="(focusOnly ? 'Focus' : (current === 'short' ? 'Short break' : (current === 'long' ? 'Long break' : 'Focus'))) + ' mode'"></p>

                <div class="relative grid h-72 w-72 place-items-center rounded-full" :class="(focusOnly || current === 'focus') ? 'bg-violet/10' : 'bg-teal/10'">
                    <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="46" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="5"/>
                        <circle cx="50" cy="50" r="46" fill="none" :stroke="(focusOnly || current === 'focus') ? '#3182ce' : '#14b8a6'" stroke-width="5" stroke-linecap="round"
                                :stroke-dasharray="289" :stroke-dashoffset="289 - (289 * progress / 100)" class="transition-all duration-300"/>
                    </svg>
                    <p class="font-mono text-7xl font-extrabold tabular-nums" x-text="display"></p>
                </div>

                <div class="mt-4 flex items-center justify-center gap-1.5" x-show="useSequence && sequence.length > 1">
                    <template x-for="(step, i) in sequence" :key="i">
                        <span class="h-2 rounded-full transition-all"
                              :class="i === sequenceIndex ? 'w-5 bg-violet' : 'w-2 bg-white/20'"></span>
                    </template>
                </div>

                <div class="mt-10 flex items-center gap-4">
                    <template x-if="!running">
                        <button @click="start()" class="grid h-16 w-16 place-items-center rounded-full bg-violet text-white shadow-2xl shadow-violet/40">
                            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                        </button>
                    </template>
                    <template x-if="running">
                        <button @click="pause()" class="grid h-16 w-16 place-items-center rounded-full bg-violet text-white shadow-2xl shadow-violet/40">
                            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="currentColor"><path d="M6 5h4v14H6zM14 5h4v14h-4z"/></svg>
                        </button>
                    </template>
                    <button @click="reset()" class="grid h-14 w-14 place-items-center rounded-full bg-white/10 hover:bg-white/20">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5"/></svg>
                    </button>
                </div>

                <div class="mt-8 flex max-w-xl flex-wrap items-center justify-center gap-3">
                    <template x-for="s in [{id:'rain',icon:'🌧️',label:'Rain'},{id:'coffee_shop',icon:'☕️',label:'Coffee shop'},{id:'lofi',icon:'🎵',label:'Lo-fi'},{id:'arcade',icon:'🕹️',label:'Arcade'},{id:'convention',icon:'🏛️',label:'Convention'},{id:'crickets',icon:'🦗',label:'Crickets'},{id:'bonfire',icon:'🔥',label:'Bonfire'},{id:'factory',icon:'🏭',label:'Factory'},{id:'barn',icon:'🐔',label:'Barn'},{id:'jungle_day',icon:'🌴',label:'Jungle'},{id:'jungle_night',icon:'🌙',label:'Jungle night'},{id:'jungle_rapids',icon:'🌊',label:'Rapids'},{id:'kids_playing',icon:'👶',label:'Kids'},{id:'kids_night',icon:'🌃',label:'Kids night'},{id:'lake_wind',icon:'🌬️',label:'Lake wind'},{id:'laundromat',icon:'🧺',label:'Laundromat'},{id:'highway',icon:'🛣️',label:'Highway'},{id:'dog_barking',icon:'🐕',label:'Dog'},{id:'farm',icon:'🚜',label:'Farm'},{id:'farm_traffic',icon:'🚜',label:'Farm traffic'},{id:'dog_outdoor',icon:'🐕',label:'Dog outdoor'},{id:'whirr',icon:'🌀',label:'Whirr'},{id:'retail',icon:'🛒',label:'Retail'},{id:'outdoor_gathering',icon:'🧑‍🤝‍🧑',label:'Gathering'},{id:'marketplace',icon:'🏪',label:'Marketplace'},{id:'spring_forest',icon:'🌲',label:'Forest'},{id:'subway',icon:'🚇',label:'Subway'},{id:'beach_parking',icon:'🏖️',label:'Beach'},{id:'swoosh',icon:'💨',label:'Swoosh'},{id:'truck_beeping',icon:'🚛',label:'Truck'},{id:'warm_afternoon',icon:'☀️',label:'Afternoon'},{id:'warm_evening',icon:'🌅',label:'Evening'},{id:'outdoor_event',icon:'🎪',label:'Event'}]" :key="s.id">
                        <button @click="toggleSound(s.id)" :title="s.label" class="grid h-12 w-12 place-items-center rounded-full text-xl transition" :class="$store.ambientSound.sound === s.id ? 'bg-violet/30' : 'bg-white/10 hover:bg-white/20'" x-text="s.icon"></button>
                    </template>
                </div>

                <div class="mt-6 w-full max-w-lg" x-show="!focusOnly">
                    <p class="mb-2 text-center text-xs font-medium uppercase tracking-wide text-cream/60">Dynamic Background</p>
                    <div class="flex flex-wrap justify-center gap-2 max-h-32 overflow-y-auto p-1 no-scrollbar">
                        <template x-for="b in bgOptions" :key="b.id">
                            <button @click="setBg(b.id)" :title="b.label"
                                    class="flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-semibold transition"
                                    :class="bgKey === b.id ? 'bg-violet text-white ring-2 ring-violet-light shadow-lg' : 'bg-white/10 hover:bg-white/20 text-cream/90'">
                                <span x-text="b.icon"></span>
                                <span x-text="b.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="mt-6 space-y-1 text-center text-sm" x-show="!focusOnly">
                    @if ($tasks->count() || $readingItems->count())
                        @php
                            $selectedTask = $tasks->firstWhere('id', $taskId);
                            $selectedReading = $readingItems->firstWhere('id', $readingItemId);
                        @endphp
                        @if ($selectedTask)
                            <p class="text-cream/50">Focusing on task: <span class="font-semibold text-cream">{{ $selectedTask->title }}</span></p>
                        @endif
                        @if ($selectedReading)
                            <p class="text-cream/50">Reading: <span class="font-semibold text-cream">{{ $selectedReading->title }}</span></p>
                        @endif
                    @endif
                </div>
            </div>
        </div>
    </template>
</div>

<script>
function pomodoro() {
    return {
        current: 'focus',
        running: false,
        remaining: 0,
        total: 0,
        progress: 0,
        display: '25:00',
        timer: null,
        fullscreen: false,
        focusOnly: false,
        showAll: false,
        showAllBgs: false,
        bgKey: localStorage.getItem('focusBg') || 'none',
        bgOptions: [
            { id:'none', label:'None', icon:'⬜', type:'none', url:null },
            { id:'gradient', label:'Gradient', icon:'🎨', type:'gradient', url:'radial-gradient(circle at 50% 30%, #1a1c3a, #0a0a1a)' },
            { id:'coffee', label:'Coffee shop', icon:'☕', type:'image', url:'https://images.unsplash.com/photo-1501339847302-ac426a4a7cbb?w=1920&q=80' },
            { id:'rain', label:'Rain window', icon:'🌧️', type:'image', url:'https://images.unsplash.com/photo-1515694346937-94d85e41e6f0?w=1920&q=80' },
            { id:'beach', label:'Beach', icon:'🏖️', type:'image', url:'https://images.unsplash.com/photo-1507525428034-b723cf961d3e?w=1920&q=80' },
            { id:'forest', label:'Forest', icon:'🌲', type:'image', url:'https://images.unsplash.com/photo-1441974231531-c6227db76b6e?w=1920&q=80' },
            { id:'mountains', label:'Mountains', icon:'⛰️', type:'image', url:'https://images.unsplash.com/photo-1506905925346-21bda4d32df4?w=1920&q=80' },
            { id:'night', label:'Night sky', icon:'🌌', type:'image', url:'https://images.unsplash.com/photo-1519681393784-d120267933ba?w=1920&q=80' },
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
            {id:'arcade',icon:'🕹️',label:'Arcade'},{id:'convention',icon:'🏛️',label:'Convention'},{id:'crickets',icon:'🦗',label:'Crickets'},
            {id:'bonfire',icon:'🔥',label:'Bonfire'},{id:'factory',icon:'🏭',label:'Factory'},{id:'barn',icon:'🐔',label:'Barn'},
            {id:'jungle_day',icon:'🌴',label:'Jungle'},{id:'jungle_night',icon:'🌙',label:'Jungle night'},{id:'jungle_rapids',icon:'🌊',label:'Rapids'},
            {id:'kids_playing',icon:'👶',label:'Kids'},{id:'kids_night',icon:'🌃',label:'Kids night'},{id:'lake_wind',icon:'🌬️',label:'Lake wind'},
            {id:'laundromat',icon:'🧺',label:'Laundromat'},{id:'highway',icon:'🛣️',label:'Highway'},{id:'dog_barking',icon:'🐕',label:'Dog'},
            {id:'farm',icon:'🚜',label:'Farm'},{id:'farm_traffic',icon:'🚜',label:'Farm traffic'},{id:'dog_outdoor',icon:'🐕',label:'Dog outdoor'},
            {id:'whirr',icon:'🌀',label:'Whirr'},{id:'retail',icon:'🛒',label:'Retail'},{id:'outdoor_gathering',icon:'🧑‍🤝‍🧑',label:'Gathering'},
            {id:'marketplace',icon:'🏪',label:'Marketplace'},{id:'spring_forest',icon:'🌲',label:'Forest'},{id:'subway',icon:'🚇',label:'Subway'},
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
            this.setMode('focus');
            this.bgKey = localStorage.getItem('focusBg') || 'none';
            if (!this.sequence) {
                this.sequence = [
                    {type:'focus', duration:this.durations.focus},
                    {type:'short', duration:this.durations.short},
                    {type:'focus', duration:this.durations.focus},
                    {type:'long', duration:this.durations.long},
                ];
                this.saveSequence();
            }
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.fullscreen) this.closeFullscreen();
            });
        },
        saveSequence() {
            localStorage.setItem('focusSequence', JSON.stringify(this.sequence));
            localStorage.setItem('focusUseSequence', this.useSequence);
        },
        addToSequence(type) {
            const dur = type === 'focus' ? this.durations.focus : type === 'short' ? this.durations.short : this.durations.long;
            this.sequence.push({type, duration: dur});
            this.saveSequence();
        },
        removeFromSequence(i) {
            if (this.sequence.length <= 1) return;
            this.sequence.splice(i, 1);
            this.saveSequence();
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
            this.reset();
        },
        start() {
            if (this.running) return;
            if (this.remaining === 0) this.remaining = this.total;
            this.running = true;
            @this.startSession(this.current, this.total);
            this.timer = setInterval(() => {
                if (this.remaining > 0) {
                    this.remaining--;
                    this.updateDisplay();
                } else {
                    this.finish();
                }
            }, 1000);
        },
        pause() {
            this.running = false;
            clearInterval(this.timer);
        },
        reset() {
            this.pause();
            if (this.useSequence && this.sequence.length) {
                const step = this.sequence[this.sequenceIndex];
                this.current = step.type;
                this.total = step.duration;
            } else {
                this.total = this.durations[this.current];
            }
            this.remaining = this.total;
            this.progress = 0;
            this.updateDisplay();
        },
        finish() {
            this.pause();
            @this.completeSession(this.current, this.total);
            const s = Alpine.store('ambientSound'); if (s) s.stop();
            this.progress = 100;
            if (this.useSequence && this.sequence.length) {
                this.sequenceIndex = (this.sequenceIndex + 1) % this.sequence.length;
                const next = this.sequence[this.sequenceIndex];
                this.current = next.type;
                this.total = next.duration;
            } else {
                if (this.current === 'focus') {
                    this.current = 'short';
                } else {
                    this.current = 'focus';
                }
                this.total = this.durations[this.current];
            }
            this.reset();
        },
        updateDisplay() {
            const m = Math.floor(this.remaining / 60);
            const s = this.remaining % 60;
            this.display = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            this.progress = this.total ? (100 - (this.remaining / this.total * 100)) : 0;
        },
        openFullscreen(mode, focusOnly = false) {
            this.current = mode;
            if (this.useSequence && this.sequence.length) {
                this.sequenceIndex = this.sequence.findIndex(s => s.type === mode);
                if (this.sequenceIndex === -1) this.sequenceIndex = 0;
            }
            this.reset();
            this.focusOnly = focusOnly;
            this.fullscreen = true;
        },
        closeFullscreen() {
            this.fullscreen = false;
        },
        toggleSound(id) {
            const store = Alpine.store('ambientSound');
            if (store) store.toggleSound(id);
        },
    }
}
</script>
