<?php

use App\Models\PomodoroSession;
use App\Models\FocusStreak;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public int $focusMinutes = 25;
    public int $breakMinutes = 5;
    public int $longBreakMinutes = 15;
    public ?int $taskId = null;

    public function tasks()
    {
        return auth()->user()->tasks()->whereNull('parent_id')->where('is_done', false)->orderBy('priority')->get();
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
            'stats' => $this->todayStats(),
        ];
    }
}; ?>

<div x-data="pomodoro()" x-init="init()" wire:ignore.self>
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
        <div class="card p-4 text-center">
            <p class="text-2xl font-extrabold text-violet">{{ $stats['minutes'] }}<span class="text-base font-medium">m</span></p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Focused today</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl font-extrabold text-teal">{{ $stats['sessions'] }}</p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Sessions</p>
        </div>
        <div class="card p-4 text-center">
            <p class="text-2xl font-extrabold text-amber">🔥</p>
            <p class="text-xs text-midnight-900/50 dark:text-cream/50">Streak</p>
        </div>
    </div>

    <!-- Week chart -->
    <div class="card mb-5 p-4">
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
    <div class="card mb-5 overflow-hidden p-6 text-center">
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
                <circle cx="50" cy="50" r="46" fill="none" :stroke="current === 'focus' ? '#7c3aed' : '#14b8a6'" stroke-width="6" stroke-linecap="round"
                        :stroke-dasharray="289" :stroke-dashoffset="289 - (289 * progress / 100)" class="transition-all duration-300"/>
            </svg>
            <div>
                <p class="font-mono text-5xl font-extrabold tabular-nums" x-text="display"></p>
                <p class="mt-1 text-sm font-medium capitalize" :class="current === 'focus' ? 'text-violet' : 'text-teal'" x-text="current === 'short' ? 'Short break' : (current === 'long' ? 'Long break' : 'Focus')"></p>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-center gap-3">
            <template x-if="!running">
                <button @click="start()" class="btn-primary px-8">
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

        @if ($tasks->count())
            <div class="mx-auto mt-5 max-w-xs" x-show="!fullscreen">
                <label class="mb-1 block text-xs font-medium text-midnight-900/50 dark:text-cream/50">Focusing on</label>
                <select wire:model="taskId" class="input py-2 text-sm">
                    <option value="">No task</option>
                    @foreach ($tasks as $t)<option value="{{ $t->id }}">{{ $t->title }}</option>@endforeach
                </select>
            </div>
        @endif
    </div>

    <!-- Ambient sounds + distraction free -->
    <div class="card mb-5 p-4">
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
    <div class="card mb-5 p-4">
        <h2 class="mb-3 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">Dynamic background</h2>
        <div class="grid grid-cols-3 gap-2">
            <template x-for="b in (showAllBgs ? bgOptions : bgOptions.slice(0, 3))" :key="b.id">
                <button @click="setBg(b.id)" class="flex flex-col items-center gap-1 rounded-xl p-3 transition"
                        :class="bgKey === b.id ? 'bg-violet/15 text-violet' : 'bg-black/5 text-midnight-900/50 dark:bg-white/5 dark:text-cream/50'">
                    <span class="text-2xl" x-text="b.icon"></span>
                    <span class="text-xs font-semibold" x-text="b.label"></span>
                </button>
            </template>
        </div>
        <button x-show="bgOptions.length > 3" @click="showAllBgs = !showAllBgs" class="btn-soft mt-2 w-full text-sm">
            <span x-text="showAllBgs ? 'Show less' : 'Show all (' + (bgOptions.length - 3) + ' more)'"></span>
        </button>
    </div>

    <!-- End of day review -->
    <div class="card p-4">
        <h2 class="mb-2 text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">End-of-day review</h2>
        @if ($stats['minutes'] > 0 || $stats['sessions'] > 0)
            <p class="text-midnight-900/70 dark:text-cream/70">You focused <span class="font-bold text-violet">{{ $stats['minutes'] }} min</span> across <span class="font-bold text-teal">{{ $stats['sessions'] }}</span> session(s) today. Nice work. 🌙</p>
        @else
            <p class="text-midnight-900/50 dark:text-cream/50">Complete a focus session to see your daily review here.</p>
        @endif
    </div>

    <!-- Fullscreen focus mode -->
    <template x-teleport="body">
        <div x-show="fullscreen" x-cloak
             class="fixed inset-0 z-50 flex flex-col items-center justify-center px-6 text-cream"
             :style="bg(bgKey).type === 'image' ? { backgroundImage: 'url(' + bg(bgKey).url + ')', backgroundSize: 'cover', backgroundPosition: 'center' } : bg(bgKey).type === 'gradient' ? { background: bg(bgKey).url } : { background: '#0a0a1a' }">
            <div class="absolute inset-0 bg-midnight-950/60" x-show="bg(bgKey).type !== 'none'"></div>
            <div class="relative z-10 flex flex-col items-center">
                <button @click="closeFullscreen()" class="self-end grid h-11 w-11 place-items-center rounded-full bg-white/10 hover:bg-white/20" aria-label="Exit focus mode">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>

                <p class="mb-2 text-sm font-semibold uppercase tracking-widest text-violet-light" x-text="(focusOnly ? 'Focus' : (current === 'short' ? 'Short break' : (current === 'long' ? 'Long break' : 'Focus'))) + ' mode'"></p>

                <div class="relative grid h-72 w-72 place-items-center rounded-full" :class="(focusOnly || current === 'focus') ? 'bg-violet/10' : 'bg-teal/10'">
                    <svg class="absolute inset-0 h-full w-full -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="46" fill="none" stroke="rgba(255,255,255,0.08)" stroke-width="5"/>
                        <circle cx="50" cy="50" r="46" fill="none" :stroke="(focusOnly || current === 'focus') ? '#7c3aed' : '#14b8a6'" stroke-width="5" stroke-linecap="round"
                                :stroke-dasharray="289" :stroke-dashoffset="289 - (289 * progress / 100)" class="transition-all duration-300"/>
                    </svg>
                    <p class="font-mono text-7xl font-extrabold tabular-nums" x-text="display"></p>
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

                <div class="mt-6 max-w-md" x-show="!focusOnly">
                    <p class="mb-2 text-center text-xs font-medium uppercase tracking-wide text-cream/40">Background</p>
                    <div class="flex flex-wrap justify-center gap-2">
                        <template x-for="b in bgOptions.slice(0, 6)" :key="b.id">
                            <button @click="setBg(b.id)" :title="b.label"
                                    class="grid h-9 w-9 place-items-center rounded-full text-sm transition"
                                    :class="bgKey === b.id ? 'bg-violet/40 ring-2 ring-violet' : 'bg-white/10 hover:bg-white/20'"
                                    x-text="b.icon"></button>
                        </template>
                    </div>
                </div>

                @if ($tasks->count())
                    <p class="mt-6 text-sm text-cream/50" x-show="!focusOnly" wire:ignore>
                        @php $firstTask = $tasks->first(); @endphp
                        Focusing on: <span class="font-semibold text-cream">{{ $firstTask->title }}</span>
                    </p>
                @endif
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
        init() {
            this.setMode('focus');
            this.bgKey = localStorage.getItem('focusBg') || 'none';
            window.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.fullscreen) this.closeFullscreen();
            });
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
            this.total = this.durations[this.current];
            this.remaining = this.total;
            this.progress = 0;
            this.updateDisplay();
        },
        finish() {
            this.pause();
            @this.completeSession(this.current, this.total);
            const s = Alpine.store('ambientSound'); if (s) s.stop();
            this.progress = 100;
            if (this.current === 'focus') {
                this.current = 'short';
            } else {
                this.current = 'focus';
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
