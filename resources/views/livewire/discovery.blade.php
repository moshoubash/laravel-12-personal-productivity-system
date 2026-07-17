<?php

use App\Models\ReadingItem;
use App\Services\RecommendationService;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    use WithPagination;

    public string $filter = 'all';
    public string $readingFilter = 'all';
    public string $search = '';
    public bool $refreshing = false;
    public $lastRefreshed = null;

    public function mount(RecommendationService $service): void
    {
        $this->lastRefreshed = cache('recommendations_refreshed_at_'.auth()->id());

        if (!$this->lastRefreshed || now()->diffInHours($this->lastRefreshed) >= 24) {
            $count = ReadingItem::where('user_id', auth()->id())->where('is_recommendation', true)->count();
            if ($count === 0) {
                $service->refresh();
                $this->lastRefreshed = cache('recommendations_refreshed_at_'.auth()->id());
            }
        }
    }

    public function refreshRecommendations(RecommendationService $service): void
    {
        $this->refreshing = true;
        $service->refresh();
        $this->lastRefreshed = cache('recommendations_refreshed_at_'.auth()->id());
        $this->refreshing = false;
    }

    public function recommendations()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_recommendation', true)
            ->when($this->filter !== 'all', fn ($q) => $q->where('type', $this->filter))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('title', 'like', '%'.$this->search.'%')
                  ->orWhere('summary', 'like', '%'.$this->search.'%')
                  ->orWhere('author', 'like', '%'.$this->search.'%');
            }))
            ->orderByDesc('created_at')
            ->get();
    }

    public function readingList()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_saved', true)
            ->when($this->readingFilter !== 'all', fn ($q) => $q->where('status', $this->readingFilter))
            ->orderByDesc('created_at')
            ->get();
    }

    public function save(int $id): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $item->update(['is_saved' => true, 'status' => 'to_read']);
    }

    public function setStatus(int $id, string $status): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $data = ['status' => $status];
        if ($status === 'done') $data['progress'] = 100;
        if ($status === 'to_read') $data['progress'] = 0;
        $item->update($data);
    }

    public function setProgress(int $id, int $progress): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $item->update([
            'progress' => max(0, min(100, $progress)),
            'status' => $progress >= 100 ? 'done' : ($progress > 0 ? 'reading' : 'to_read'),
        ]);
    }

    public function remove(int $id): void
    {
        ReadingItem::where('user_id', auth()->id())->findOrFail($id)->delete();
    }

    public function with(): array
    {
        $recommendations = $this->recommendations();
        $readingList = $this->readingList();
        $totalSaved = ReadingItem::where('user_id', auth()->id())->where('is_saved', true)->count();
        $reading = ReadingItem::where('user_id', auth()->id())->where('is_saved', true)->where('status', 'reading')->count();
        $done = ReadingItem::where('user_id', auth()->id())->where('is_saved', true)->where('status', 'done')->count();

        return [
            'recommendations' => $recommendations,
            'readingList' => $readingList,
            'totalSaved' => $totalSaved,
            'readingCount' => $reading,
            'doneCount' => $done,
        ];
    }
}; ?>

<div x-data="{ tab: 'discover', saved: false }">
    <header class="mb-5">
        <h1 class="text-3xl font-extrabold tracking-tight">Discovery & growth</h1>
        <p class="text-midnight-900/50 dark:text-cream/50">Curated reading on the mind, behavior, and productivity.</p>
    </header>

    <!-- Stats summary -->
    <div class="mb-5 grid grid-cols-3 gap-2" x-show="tab === 'reading'" x-cloak>
        <div class="card p-3 text-center">
            <p class="text-lg font-extrabold text-violet">{{ $totalSaved }}</p>
            <p class="text-[11px] text-midnight-900/50 dark:text-cream/50">Saved</p>
        </div>
        <div class="card p-3 text-center">
            <p class="text-lg font-extrabold text-amber">{{ $readingCount }}</p>
            <p class="text-[11px] text-midnight-900/50 dark:text-cream/50">Reading</p>
        </div>
        <div class="card p-3 text-center">
            <p class="text-lg font-extrabold text-teal">{{ $doneCount }}</p>
            <p class="text-[11px] text-midnight-900/50 dark:text-cream/50">Done</p>
        </div>
    </div>

    <!-- Sortable notification -->
    <div x-show="saved" x-transition x-cloak class="mb-4 rounded-xl bg-teal/15 px-4 py-3 text-sm font-medium text-teal">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
            Saved to your reading list
        </div>
    </div>

    <!-- Tabs -->
    <div class="mb-5">
        <div class="flex rounded-2xl bg-black/5 p-1 dark:bg-white/5">
            <button @click="tab = 'discover'" class="flex-1 rounded-xl py-2.5 text-sm font-bold transition" :class="tab === 'discover' ? 'bg-white shadow dark:bg-midnight-800' : 'text-midnight-900/50 dark:text-cream/50'">
                Discover <span class="text-xs font-normal opacity-60">({{ $recommendations->count() }})</span>
            </button>
            <button @click="tab = 'reading'" class="flex-1 rounded-xl py-2.5 text-sm font-bold transition" :class="tab === 'reading' ? 'bg-white shadow dark:bg-midnight-800' : 'text-midnight-900/50 dark:text-cream/50'">
                My reading list <span class="text-xs font-normal opacity-60">({{ $totalSaved }})</span>
            </button>
        </div>

        <!-- Discover -->
        <div x-show="tab === 'discover'" x-cloak x-transition x-transition.duration.200ms class="mt-4 w-full">
            <div class="mb-2 flex flex-wrap items-center gap-2">
                @foreach (['all' => 'All', 'paper' => 'Papers', 'book' => 'Books', 'article' => 'Articles'] as $k => $label)
                    <button wire:click="$set('filter', '{{ $k }}')" class="chip transition {{ $filter === $k ? 'bg-violet text-white' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">{{ $label }}</button>
                @endforeach
                <div class="relative w-full sm:ml-auto sm:w-48">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-midnight-900/40 dark:text-cream/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input wire:model.live.debounce.300ms="search" type="search" placeholder="Search..." class="input h-9 w-full py-0 pl-9 text-sm">
                </div>
            </div>
            <div class="mb-4 flex items-center justify-between text-xs text-midnight-900/40 dark:text-cream/40">
                <span>
                    @if ($lastRefreshed)
                        Updated <time datetime="{{ $lastRefreshed->toIso8601String() }}" title="{{ $lastRefreshed->format('M j, g:i A') }}">{{ $lastRefreshed->diffForHumans() }}</time>
                    @else
                        Fresh daily recommendations
                    @endif
                </span>
                <button wire:click="refreshRecommendations" wire:loading.class="opacity-50 pointer-events-none" wire:target="refreshRecommendations" class="flex items-center gap-1 rounded-lg px-2 py-1 text-violet hover:bg-violet/10 transition">
                    <svg class="h-3.5 w-3.5" :class="$wire.refreshing ? 'animate-spin' : ''" wire:loading.remove wire:target="refreshRecommendations" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 4v6h6M23 20v-6h-6"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                    <svg class="h-3.5 w-3.5 animate-spin" wire:loading wire:target="refreshRecommendations" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                    <span wire:loading.remove wire:target="refreshRecommendations">Refresh</span>
                    <span wire:loading wire:target="refreshRecommendations">Refreshing...</span>
                </button>
            </div>
            <div class="space-y-3">
                @forelse ($recommendations as $item)
                    <div class="card animate-pop p-4" wire:key="rec-{{ $item->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="mb-1 flex items-center gap-2 text-xs">
                                    <span class="chip bg-violet/10 text-violet capitalize">{{ $item->type }}</span>
                                    @if ($item->author)<span class="truncate text-midnight-900/40 dark:text-cream/40">{{ $item->author }}</span>@endif
                                </div>
                                <h3 class="font-bold leading-snug">{{ $item->title }}</h3>
                                <p class="mt-1 text-sm text-midnight-900/60 dark:text-cream/60 line-clamp-2">{{ $item->summary }}</p>
                                @if ($item->tags)
                                    <div class="mt-2 flex flex-wrap gap-1">
                                        @foreach ($item->tags as $tag)
                                            <span class="chip bg-teal/10 text-teal">#{{ $tag }}</span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="mt-3 flex items-center gap-2">
                            <button x-data="{ saving: false }"
                                    @click="
                                        saving = true;
                                        $wire.save({{ $item->id }}).then(() => {
                                            setTimeout(() => { saving = false; tab = 'reading'; saved = true; setTimeout(() => saved = false, 2500); }, 400);
                                        });
                                    "
                                    :class="saving ? 'bg-teal text-white shadow-lg shadow-teal/30' : 'btn-soft'"
                                    :disabled="saving"
                                    class="btn text-sm">
                                <template x-if="!saving">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                </template>
                                <template x-if="saving">
                                    <svg class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                                </template>
                                <span x-text="saving ? 'Saved!' : 'Save'"></span>
                            </button>
                            @if ($item->source_url)
                                <a href="{{ $item->source_url }}" target="_blank" rel="noopener" class="btn-ghost text-sm">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                                    Open
                                </a>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">
                        <div class="text-4xl">🔍</div>
                        <p class="mt-2 font-semibold">{{ $search ? 'No results found' : 'No recommendations yet' }}</p>
                        <p class="mt-1 text-sm">{{ $search ? 'Try a different search term.' : 'New recommendations will appear here as they become available.' }}</p>
                    </div>
                @endforelse
            </div>
        </div>

        <!-- Reading list -->
        <div x-show="tab === 'reading'" x-cloak x-transition x-transition.duration.200ms class="mt-4 w-full">
            <div class="mb-3 flex gap-2">
                @foreach (['all' => 'All', 'to_read' => 'To read', 'reading' => 'Reading', 'done' => 'Done'] as $k => $label)
                    <button wire:click="$set('readingFilter', '{{ $k }}')" class="chip transition {{ $readingFilter === $k ? 'bg-violet text-white' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="space-y-3">
                @forelse ($readingList as $item)
                    <div class="card animate-pop p-4" wire:key="rd-{{ $item->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1 min-w-0">
                                <div class="mb-1 flex items-center gap-2 text-xs">
                                    <span class="chip bg-violet/10 text-violet capitalize">{{ $item->type }}</span>
                                    @if ($item->author)<span class="truncate text-midnight-900/40 dark:text-cream/40">{{ $item->author }}</span>@endif
                                </div>
                                <h3 class="font-bold leading-snug">{{ $item->title }}</h3>
                                @if ($item->summary)
                                    <p class="mt-1 text-sm text-midnight-900/60 dark:text-cream/60 line-clamp-2">{{ $item->summary }}</p>
                                @endif
                            </div>
                            <button wire:click="remove({{ $item->id }})" wire:confirm="Remove from list?" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Remove">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                            </button>
                        </div>

                        <!-- Progress bar -->
                        <div class="mt-3">
                            <div class="flex h-1.5 w-full overflow-hidden rounded-full bg-black/10 dark:bg-white/10">
                                <div class="rounded-full transition-all duration-300 @class([
                                    'bg-teal' => $item->status === 'done',
                                    'bg-violet' => $item->status === 'reading',
                                    'bg-amber' => $item->status === 'to_read',
                                ])" style="width: {{ $item->progress }}%"></div>
                            </div>
                            <div class="mt-1.5 flex items-center justify-between">
                                <div class="flex items-center gap-1.5">
                                    <button wire:click="setStatus({{ $item->id }}, 'to_read')"
                                            class="chip text-[11px] transition-all {{ $item->status === 'to_read' ? 'bg-amber/15 text-amber font-semibold ring-1 ring-amber/30' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">
                                        📋 To read
                                    </button>
                                    <button wire:click="setStatus({{ $item->id }}, 'reading')"
                                            class="chip text-[11px] transition-all {{ $item->status === 'reading' ? 'bg-violet/15 text-violet font-semibold ring-1 ring-violet/30' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">
                                        📖 Reading
                                    </button>
                                    <button wire:click="setStatus({{ $item->id }}, 'done')"
                                            class="chip text-[11px] transition-all {{ $item->status === 'done' ? 'bg-teal/15 text-teal font-semibold ring-1 ring-teal/30' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">
                                        ✅ Done
                                    </button>
                                </div>
                                <span class="text-xs font-medium tabular-nums {{ $item->progress >= 100 ? 'text-teal' : 'text-midnight-900/50 dark:text-cream/50' }}">{{ $item->progress }}%</span>
                            </div>
                        </div>

                        @if ($item->source_url)
                            <div class="mt-2">
                                <a href="{{ $item->source_url }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs text-violet/70 hover:text-violet">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                                    <span class="truncate max-w-[300px]">{{ $item->source_url }}</span>
                                </a>
                            </div>
                        @endif

                        @if ($item->tags)
                            <div class="mt-2 flex flex-wrap gap-1">
                                @foreach ($item->tags as $tag)
                                    <span class="chip bg-teal/10 text-teal">#{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">
                        <div class="text-5xl">📚</div>
                        <p class="mt-3 font-bold text-midnight-900 dark:text-cream">Your reading list is empty</p>
                        <p class="mt-1 text-sm">Save recommendations from Discover to track your progress.</p>
                        <button @click="tab = 'discover'" class="btn-soft mt-4">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg>
                            Browse recommendations
                        </button>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
