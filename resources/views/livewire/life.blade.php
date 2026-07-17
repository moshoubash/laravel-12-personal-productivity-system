<?php

use App\Models\Goal;
use App\Models\LifeArea;
use App\Models\Habit;
use App\Models\Milestone;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public string $newGoal = '';
    public ?string $newGoalArea = null;
    public ?string $newGoalDate = null;
    public array $milestonesInput = [];

    public string $newHabit = '';
    public ?string $newHabitArea = null;
    public string $newHabitIcon = '✅';
    public array $habitIcons = ['✅','📖','🧘','🏃','💪','💧','🥗','😴','💻','✍️','🎵','🎨','📞','📚','🧹','🚶','🚴','🧎','🙏','💛','☕','🌱','🎯','🧠','📝','🎧','🏋️','🚿','🧘‍♀️','🐕','🌅'];

    public function mount(): void
    {
        $this->newGoalArea = optional(auth()->user()->lifeAreas()->first())->id;
        $this->newHabitArea = $this->newGoalArea;
    }

    public function goals()
    {
        return auth()->user()->goals()->where('status', '!=', 'archived')->orderBy('sort_order')->with('milestones')->get();
    }

    public function areas()
    {
        return auth()->user()->lifeAreas()->orderBy('sort_order')->get();
    }

    public function habits()
    {
        return auth()->user()->habits()->with(['logs' => fn ($q) => $q->where('logged_date', Carbon::today())])->get();
    }

    public function addMilestoneField(): void
    {
        $this->milestonesInput[] = '';
    }

    public function removeMilestoneField(int $i): void
    {
        unset($this->milestonesInput[$i]);
        $this->milestonesInput = array_values($this->milestonesInput);
    }

    public function addGoal(): void
    {
        $this->validate([
            'newGoal' => 'required|string|max:255',
            'newGoalArea' => 'nullable|exists:life_areas,id',
            'newGoalDate' => 'nullable|date',
            'milestonesInput' => 'array',
        ]);

        $max = auth()->user()->goals()->max('sort_order') ?? 0;
        $goal = auth()->user()->goals()->create([
            'title' => $this->newGoal,
            'life_area_id' => $this->newGoalArea,
            'target_date' => $this->newGoalDate,
            'sort_order' => $max + 1,
        ]);

        $ms = array_filter(array_map('trim', $this->milestonesInput), fn ($v) => $v !== '');
        foreach ($ms as $i => $title) {
            $goal->milestones()->create(['user_id' => auth()->id(), 'title' => $title, 'sort_order' => $i]);
        }

        $this->reset(['newGoal', 'newGoalDate', 'milestonesInput']);
        $this->newGoalArea = optional(auth()->user()->lifeAreas()->first())->id;
    }

    public function toggleMilestone(int $id): void
    {
        $ms = auth()->user()->goals()->whereHas('milestones')->first()?->milestones()->find($id)
            ?? Milestone::where('id', $id)->where('user_id', auth()->id())->firstOrFail();
        $ms->update(['is_done' => !$ms->is_done, 'completed_at' => !$ms->is_done ? now() : null]);
    }

    public function deleteGoal(int $id): void
    {
        auth()->user()->goals()->findOrFail($id)->delete();
    }

    public function addHabit(): void
    {
        $this->validate([
            'newHabit' => 'required|string|max:255',
            'newHabitArea' => 'nullable|exists:life_areas,id',
        ]);
        $colors = ['#14b8a6', '#7c3aed', '#f59e0b', '#ec4899', '#3b82f6', '#22c55e'];
        auth()->user()->habits()->create([
            'name' => $this->newHabit,
            'life_area_id' => $this->newHabitArea,
            'icon' => $this->newHabitIcon,
            'color' => $colors[count(auth()->user()->habits) % count($colors)],
        ]);
        $this->reset(['newHabit']);
    }

    public function toggleHabit(int $id): void
    {
        $habit = auth()->user()->habits()->findOrFail($id);
        $today = Carbon::today();
        $log = $habit->logs()->where('logged_date', $today)->first();
        if ($log) { $log->delete(); } else { $habit->logs()->create(['user_id' => auth()->id(), 'logged_date' => $today]); }
    }

    public function deleteHabit(int $id): void
    {
        auth()->user()->habits()->findOrFail($id)->delete();
    }

    public function with(): array
    {
        return [
            'goals' => $this->goals(),
            'areas' => $this->areas(),
            'habits' => $this->habits(),
        ];
    }
}; ?>

<div>
    <header class="mb-5">
        <h1 class="text-3xl font-extrabold tracking-tight">My Life</h1>
        <p class="text-midnight-900/50 dark:text-cream/50">Long-term goals, milestones, and daily habits.</p>
    </header>

    <!-- Goals -->
    <section class="mb-8">
        <h2 class="mb-3 text-lg font-extrabold">Goals & milestones</h2>

        <form wire:submit="addGoal" class="card mb-4 p-4">
            <div class="flex flex-col gap-2 sm:flex-row">
                <input wire:model="newGoal" type="text" placeholder="A meaningful long-term goal…" class="input flex-1" maxlength="255" autocomplete="off">
                <select wire:model="newGoalArea" class="input w-auto">
                    <option value="">No area</option>
                    @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
                </select>
                <input wire:model="newGoalDate" type="date" class="input w-auto">
            </div>
            <div class="mt-3 space-y-2">
                @foreach ($milestonesInput as $i => $m)
                    <div class="flex items-center gap-2">
                        <input wire:model="milestonesInput.{{ $i }}" type="text" placeholder="Milestone {{ $i + 1 }}…" class="input py-2 text-sm">
                        <button type="button" wire:click="removeMilestoneField({{ $i }})" class="grid h-9 w-9 shrink-0 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Remove">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                @endforeach
                <button type="button" wire:click="addMilestoneField" class="btn-ghost text-sm">+ Add milestone</button>
            </div>
            <button type="submit" class="btn-primary mt-3 w-full sm:w-auto">Create goal</button>
        </form>

        <div class="space-y-3">
            @forelse ($goals as $goal)
                <div class="card p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-bold">{{ $goal->title }}</h3>
                                @if ($goal->lifeArea)
                                    <span class="chip" style="background-color: {{ $goal->lifeArea->color }}1a; color: {{ $goal->lifeArea->color }}">{{ $goal->lifeArea->name }}</span>
                                @endif
                            </div>
                            @if ($goal->target_date)
                                <p class="text-xs text-midnight-900/50 dark:text-cream/50">Target: {{ $goal->target_date->format('M j, Y') }}</p>
                            @endif
                        </div>
                        <button wire:click="deleteGoal({{ $goal->id }})" wire:confirm="Delete this goal?" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Delete">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </div>

                    <div class="mt-3">
                        <div class="mb-2 flex items-center justify-between text-xs">
                            <span class="font-semibold text-midnight-900/60 dark:text-cream/60">Progress</span>
                            <span class="font-bold text-violet">{{ $goal->progress }}%</span>
                        </div>
                        <div class="h-2 w-full overflow-hidden rounded-full bg-black/5 dark:bg-white/5">
                            <div class="h-full rounded-full bg-gradient-to-r from-violet to-teal transition-all" style="width: {{ $goal->progress }}%"></div>
                        </div>
                    </div>

                    <div class="mt-4 space-y-2">
                        @forelse ($goal->milestones as $ms)
                            <button wire:click="toggleMilestone({{ $ms->id }})" class="flex w-full items-center gap-3 rounded-xl p-2 text-left transition hover:bg-black/5 dark:hover:bg-white/5">
                                <span class="grid h-6 w-6 shrink-0 place-items-center rounded-full border-2 {{ $ms->is_done ? 'border-teal bg-teal text-white' : 'border-black/20 dark:border-white/20' }}">
                                    @if ($ms->is_done)<svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@endif
                                </span>
                                <span class="flex-1 {{ $ms->is_done ? 'line-through opacity-50' : 'font-medium' }}">{{ $ms->title }}</span>
                                @if ($ms->target_date)<span class="text-xs text-midnight-900/40 dark:text-cream/40">{{ $ms->target_date->format('M j') }}</span>@endif
                            </button>
                        @empty
                            <p class="text-sm text-midnight-900/40 dark:text-cream/40">No milestones yet.</p>
                        @endforelse
                    </div>
                </div>
            @empty
                <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">
                    <div class="text-4xl">🎯</div>
                    <p class="mt-2 font-semibold">Set your first goal</p>
                </div>
            @endforelse
        </div>
    </section>

    <!-- Habits -->
    <section>
        <h2 class="mb-3 text-lg font-extrabold">Habits</h2>
        <form wire:submit="addHabit" class="card mb-4 flex flex-col gap-2 p-4 sm:flex-row">
            <input wire:model="newHabit" type="text" placeholder="New habit (e.g. Meditate)…" class="input flex-1" maxlength="255" autocomplete="off">
            <select wire:model="newHabitArea" class="input w-auto">
                <option value="">No area</option>
                @foreach ($areas as $a)<option value="{{ $a->id }}">{{ $a->name }}</option>@endforeach
            </select>
            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" class="grid h-[46px] w-[46px] place-items-center rounded-xl border-0 bg-cream-100 text-xl ring-1 ring-inset ring-black/10 dark:bg-midnight-800 dark:ring-white/10">{{ $newHabitIcon }}</button>
                <div x-show="open" x-cloak @click.outside="open = false" class="absolute bottom-full left-1/2 z-20 mb-2 grid w-64 -translate-x-1/2 grid-cols-6 gap-1 rounded-2xl bg-white p-3 shadow-xl ring-1 ring-black/5 dark:bg-midnight-800 dark:ring-white/10">
                    @foreach ($habitIcons as $icon)
                        <button type="button" wire:click="$set('newHabitIcon', '{{ $icon }}')" @click="open = false" class="grid h-9 w-9 place-items-center rounded-xl text-lg transition hover:bg-black/5 dark:hover:bg-white/10 {{ $newHabitIcon === $icon ? 'bg-violet/15 ring-2 ring-violet' : '' }}">{{ $icon }}</button>
                    @endforeach
                </div>
            </div>
            <button type="submit" class="btn-primary">Add</button>
        </form>

        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            @forelse ($habits as $habit)
                @php $done = $habit->logs->isNotEmpty(); @endphp
                <div class="card flex flex-col items-center gap-2 p-4 text-center">
                    <button wire:click="toggleHabit({{ $habit->id }})" class="grid h-14 w-14 place-items-center rounded-2xl text-2xl transition {{ $done ? 'ring-2' : '' }}" style="background-color: {{ $habit->color }}1a; {{ $done ? 'box-shadow: 0 0 0 2px '.$habit->color.'66;' : '' }}">
                        {{ $habit->icon_display }}
                    </button>
                    <span class="text-sm font-semibold">{{ $habit->name }}</span>
                    <div class="flex items-center gap-2">
                        <span class="chip {{ $done ? 'text-white' : 'bg-black/5 text-midnight-900/40 dark:bg-white/5 dark:text-cream/40' }}" style="{{ $done ? 'background-color: '.$habit->color : '' }}">{{ $done ? 'Today ✓' : 'Today' }}</span>
                        <button wire:click="deleteHabit({{ $habit->id }})" wire:confirm="Delete this habit?" class="grid h-7 w-7 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Delete">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </div>
                </div>
            @empty
                <p class="col-span-2 text-sm text-midnight-900/50 dark:text-cream/50">No habits yet.</p>
            @endforelse
        </div>
    </section>
</div>
