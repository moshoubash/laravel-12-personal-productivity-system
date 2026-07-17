<?php

use App\Models\Task;
use App\Models\LifeArea;
use App\Models\Habit;
use App\Models\HabitLog;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    use WithPagination;

    public string $newTask = '';
    public ?string $newTaskArea = null;
    public string $newTaskPriority = 'medium';
    public ?string $newTaskDue = null;

    public array $expanded = [];

    public function mount(): void
    {
        $this->newTaskArea = optional(auth()->user()->lifeAreas()->first())->id;
    }

    public function areas()
    {
        return auth()->user()->lifeAreas()->with(['tasks' => fn ($q) => $q->whereNull('parent_id')->orderBy('sort_order')])->orderBy('sort_order')->get();
    }

    public function todayTasks()
    {
        return auth()->user()->tasks()
            ->whereNull('parent_id')
            ->where('is_done', false)
            ->where(function ($q) {
                $q->whereDate('due_date', '<=', Carbon::today())
                  ->orWhereNull('due_date');
            })
            ->with('lifeArea')
            ->orderByRaw("CASE priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'medium' THEN 2 WHEN 'low' THEN 3 END")
            ->orderBy('due_date')
            ->get();
    }

    public function habits()
    {
        return auth()->user()->habits()->with(['logs' => fn ($q) => $q->where('logged_date', Carbon::today())])->get();
    }

    public function weekStats(): array
    {
        $start = Carbon::today()->startOfWeek();
        $days = [];
        for ($i = 0; $i < 7; $i++) {
            $date = $start->copy()->addDays($i);
            $count = auth()->user()->tasks()->where('is_done', true)->whereDate('completed_at', $date)->count();
            $days[] = [
                'label' => $date->format('D'),
                'day' => $date->format('j'),
                'count' => $count,
                'isToday' => $date->isToday(),
            ];
        }
        $weekDone = auth()->user()->tasks()->where('is_done', true)->whereBetween('completed_at', [$start, Carbon::today()->endOfDay()])->count();
        $weekTotal = auth()->user()->tasks()->whereBetween('created_at', [$start, Carbon::today()->endOfDay()])->count();

        return ['days' => $days, 'done' => $weekDone, 'total' => $weekTotal];
    }

    public function addTask(): void
    {
        $this->validate([
            'newTask' => 'required|string|max:255',
            'newTaskArea' => 'nullable|exists:life_areas,id',
            'newTaskPriority' => 'in:low,medium,high,urgent',
            'newTaskDue' => 'nullable|date',
        ]);

        $max = auth()->user()->tasks()->whereNull('parent_id')->max('sort_order') ?? 0;

        auth()->user()->tasks()->create([
            'title' => $this->newTask,
            'life_area_id' => $this->newTaskArea,
            'priority' => $this->newTaskPriority,
            'due_date' => $this->newTaskDue,
            'sort_order' => $max + 1,
        ]);

        $this->reset(['newTask', 'newTaskPriority', 'newTaskDue']);
        $this->newTaskArea = optional(auth()->user()->lifeAreas()->first())->id;
    }

    public function toggleTask(int $id): void
    {
        $task = auth()->user()->tasks()->findOrFail($id);
        $task->update([
            'is_done' => !$task->is_done,
            'completed_at' => !$task->is_done ? now() : null,
        ]);
    }

    public function toggleSubtask(int $id): void
    {
        $task = auth()->user()->tasks()->findOrFail($id);
        $task->update(['is_done' => !$task->is_done, 'completed_at' => !$task->is_done ? now() : null]);
    }

    public function deleteTask(int $id): void
    {
        auth()->user()->tasks()->findOrFail($id)->delete();
    }

    public function addSubtask(int $parentId, string $title): void
    {
        $title = trim($title);
        if (!$title) return;
        $parent = auth()->user()->tasks()->findOrFail($parentId);
        $max = $parent->subtasks()->max('sort_order') ?? 0;
        $parent->subtasks()->create([
            'user_id' => auth()->id(),
            'title' => $title,
            'life_area_id' => $parent->life_area_id,
            'priority' => $parent->priority,
            'sort_order' => $max + 1,
        ]);
    }

    #[On('add-subtask')]
    public function onAddSubtask(int $parentId, string $title): void
    {
        $this->addSubtask($parentId, $title);
    }

    public function reorderTasks(array $order): void
    {
        foreach ($order as $index => $id) {
            Task::where('id', $id)->where('user_id', auth()->id())->update(['sort_order' => $index]);
        }
    }

    public function toggleHabit(int $id): void
    {
        $habit = auth()->user()->habits()->findOrFail($id);
        $today = Carbon::today();
        $log = $habit->logs()->where('logged_date', $today)->first();
        if ($log) {
            $log->delete();
        } else {
            $habit->logs()->create(['user_id' => auth()->id(), 'logged_date' => $today]);
        }
    }

    public function toggleExpand(int $id): void
    {
        if (in_array($id, $this->expanded)) {
            $this->expanded = array_values(array_diff($this->expanded, [$id]));
        } else {
            $this->expanded[] = $id;
        }
    }

    public function with(): array
    {
        return [
            'areas' => $this->areas(),
            'todayTasks' => $this->todayTasks(),
            'habits' => $this->habits(),
            'week' => $this->weekStats(),
        ];
    }
}; ?>

<div>
    <!-- Greeting hero -->
    <div class="mb-5 flex items-end justify-between">
        <div>
            <p class="text-sm font-medium text-violet">{{ now()->format('l, F j') }}</p>
            <h1 class="text-3xl font-extrabold tracking-tight">Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        </div>
    </div>

    <!-- Weekly overview -->
    <div class="card mb-5 p-4">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wide text-midnight-900/50 dark:text-cream/50">This week</h2>
            <span class="chip bg-teal/10 text-teal">{{ $week['done'] }} / {{ $week['total'] }} done</span>
        </div>
        <div class="flex items-end justify-between gap-1">
            @foreach ($week['days'] as $d)
                <div class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-xs font-semibold {{ $d['isToday'] ? 'text-violet' : 'text-midnight-900/40 dark:text-cream/40' }}">{{ $d['label'] }}</span>
                    <div class="grid h-9 w-9 place-items-center rounded-xl text-sm font-bold {{ $d['isToday'] ? 'bg-violet text-white' : 'bg-black/5 dark:bg-white/5' }}">
                        {{ $d['day'] }}
                    </div>
                    <span class="h-1.5 w-1.5 rounded-full {{ $d['count'] > 0 ? 'bg-teal' : 'bg-black/10 dark:bg-white/10' }}"></span>
                </div>
            @endforeach
        </div>
    </div>

    <!-- Add task -->
    <form wire:submit="addTask" class="card mb-5 p-4">
        <div class="flex items-center gap-2">
            <input wire:model="newTask" type="text" placeholder="Add a task for today…" class="input flex-1" maxlength="255" autocomplete="off">
            <button type="submit" class="btn-primary h-12 w-12 shrink-0 !px-0" aria-label="Add task">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
            </button>
        </div>
        <div class="mt-3 flex flex-wrap items-center gap-2">
            <select wire:model="newTaskArea" class="input w-auto flex-1 py-2 text-sm">
                <option value="">No area</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}">{{ $area->name }}</option>
                @endforeach
            </select>
            <select wire:model="newTaskPriority" class="input w-auto py-2 text-sm">
                <option value="low">Low</option>
                <option value="medium">Medium</option>
                <option value="high">High</option>
                <option value="urgent">Urgent</option>
            </select>
            <input wire:model="newTaskDue" type="date" class="input w-auto py-2 text-sm">
        </div>
    </form>

    <!-- Today's priorities -->
    <div class="mb-5">
        <h2 class="mb-3 text-lg font-extrabold">Today's priorities</h2>
        <div class="space-y-2" x-sortable="$wire.reorderTasks(ids)">
            @forelse ($todayTasks as $task)
                <div data-sortable-id="{{ $task->id }}" wire:key="task-{{ $task->id }}" class="card p-3">
                    <div class="flex items-center gap-3">
                        <button wire:click="toggleTask({{ $task->id }})" class="grid h-7 w-7 shrink-0 place-items-center rounded-full border-2 transition {{ $task->is_done ? 'border-teal bg-teal text-white' : 'border-black/20 dark:border-white/20' }}" aria-label="Toggle complete">
                            @if ($task->is_done)<svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@endif
                        </button>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold {{ $task->is_done ? 'line-through opacity-50' : '' }}">{{ $task->title }}</p>
                            <div class="mt-0.5 flex items-center gap-2 text-xs text-midnight-900/50 dark:text-cream/50">
                                @if ($task->lifeArea)
                                    <span class="chip" style="background-color: {{ $task->lifeArea->color }}1a; color: {{ $task->lifeArea->color }}">{{ $task->lifeArea->name }}</span>
                                @endif
                                @if ($task->due_date)
                                    <span>📅 {{ $task->due_date->format('M j') }}</span>
                                @endif
                                @if ($task->priority === 'urgent' || $task->priority === 'high')
                                    <span class="chip bg-red-500/10 text-red-500">{{ ucfirst($task->priority) }}</span>
                                @endif
                                @if ($task->subtasks->count())
                                    <span>☑ {{ $task->subtasks->where('is_done', true)->count() }}/{{ $task->subtasks->count() }}</span>
                                @endif
                            </div>
                        </div>
                        <div class="flex items-center gap-1">
                            @if ($task->subtasks->count())
                                <button wire:click="toggleExpand({{ $task->id }})" class="grid h-8 w-8 place-items-center rounded-lg text-midnight-900/40 hover:bg-black/5 dark:text-cream/40 dark:hover:bg-white/5" aria-label="Expand">
                                    <svg class="h-5 w-5 transition {{ in_array($task->id, $expanded) ? 'rotate-180' : '' }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
                                </button>
                            @endif
                            <button wire:click="deleteTask({{ $task->id }})" wire:confirm="Delete this task?" class="grid h-8 w-8 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Delete">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                            </button>
                        </div>
                    </div>

                    @if (in_array($task->id, $expanded))
                        <div class="mt-3 space-y-2 border-t border-black/5 pt-3 dark:border-white/5">
                            @foreach ($task->subtasks as $sub)
                                <div class="flex items-center gap-2">
                                    <button wire:click="toggleSubtask({{ $sub->id }})" class="grid h-5 w-5 shrink-0 place-items-center rounded-full border-2 {{ $sub->is_done ? 'border-teal bg-teal text-white' : 'border-black/20 dark:border-white/20' }}" aria-label="Toggle subtask">
                                        @if ($sub->is_done)<svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@endif
                                    </button>
                                    <span class="text-sm {{ $sub->is_done ? 'line-through opacity-50' : '' }}">{{ $sub->title }}</span>
                                </div>
                            @endforeach
                            <livewire:task-subtask-creator :task-id="$task->id" :wire:key="'sub-'.$task->id" />
                        </div>
                    @endif
                </div>
            @empty
                <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">
                    <div class="text-4xl">🎉</div>
                    <p class="mt-2 font-semibold">You're all caught up!</p>
                    <p class="text-sm">Add a task above to get started.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Habits -->
    <div class="mb-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-lg font-extrabold">Habits</h2>
        </div>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @forelse ($habits as $habit)
                @php $done = $habit->logs->isNotEmpty(); @endphp
                <button wire:click="toggleHabit({{ $habit->id }})" class="card flex flex-col items-center gap-2 p-4 text-center transition {{ $done ? 'ring-2' : '' }}" style="{{ $done ? 'box-shadow: 0 0 0 2px '.$habit->color.'66;' : '' }}">
                    <span class="grid h-11 w-11 place-items-center rounded-full text-xl" style="background-color: {{ $habit->color }}1a;">{{ $habit->icon_display }}</span>
                    <span class="text-sm font-semibold">{{ $habit->name }}</span>
                    <span class="chip {{ $done ? 'text-white' : 'bg-black/5 text-midnight-900/40 dark:bg-white/5 dark:text-cream/40' }}" style="{{ $done ? 'background-color: '.$habit->color : '' }}">{{ $done ? 'Done' : 'Tap' }}</span>
                </button>
            @empty
                <p class="col-span-2 text-sm text-midnight-900/50 dark:text-cream/50">No habits yet. Add them from the My Life page.</p>
            @endforelse
        </div>
    </div>

    <!-- Life areas -->
    <div class="mb-5">
        <h2 class="mb-3 text-lg font-extrabold">By life area</h2>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ($areas as $area)
                @php
                    $open = $area->tasks->where('is_done', false)->count();
                    $done = $area->tasks->where('is_done', true)->count();
                    $total = $open + $done;
                    $pct = $total ? round($done / $total * 100) : 0;
                @endphp
                <div class="card p-4">
                    <div class="mb-3 flex items-center gap-3">
                        <span class="grid h-10 w-10 place-items-center rounded-xl text-lg" style="background-color: {{ $area->color }}1a;">{{ $area->icon }}</span>
                        <div class="flex-1">
                            <p class="font-bold">{{ $area->name }}</p>
                            <p class="text-xs text-midnight-900/50 dark:text-cream/50">{{ $open }} open · {{ $done }} done</p>
                        </div>
                        <span class="text-sm font-bold" style="color: {{ $area->color }}">{{ $pct }}%</span>
                    </div>
                    <div class="h-2 w-full overflow-hidden rounded-full bg-black/5 dark:bg-white/5">
                        <div class="h-full rounded-full transition-all" style="width: {{ $pct }}%; background-color: {{ $area->color }}"></div>
                    </div>
                    <div class="mt-3 space-y-1.5">
                        @foreach ($area->tasks->where('is_done', false)->take(4) as $t)
                            <div class="flex items-center gap-2 text-sm">
                                <button wire:click="toggleTask({{ $t->id }})" class="grid h-4 w-4 shrink-0 place-items-center rounded-full border-2 {{ $t->is_done ? 'border-teal bg-teal text-white' : 'border-black/20 dark:border-white/20' }}" aria-label="Toggle">
                                    @if ($t->is_done)<svg class="h-2.5 w-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>@endif
                                </button>
                                <span class="truncate">{{ $t->title }}</span>
                            </div>
                        @endforeach
                        @if ($open === 0)
                            <p class="text-sm text-midnight-900/40 dark:text-cream/40">All done ✨</p>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
