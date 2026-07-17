<?php

use App\Models\ReadingItem;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    use WithPagination;

    public string $filter = 'all';
    public string $readingFilter = 'all';

    public function recommendations()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_recommendation', true)
            ->when($this->filter !== 'all', fn ($q) => $q->where('type', $this->filter))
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
        $this->dispatch('notify', 'Saved to your reading list');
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
        return [
            'recommendations' => $this->recommendations(),
            'readingList' => $this->readingList(),
        ];
    }
}; ?>

<div>
    <header class="mb-5">
        <h1 class="text-3xl font-extrabold tracking-tight">Discovery & growth</h1>
        <p class="text-midnight-900/50 dark:text-cream/50">Curated reading on the mind, behavior, and productivity.</p>
    </header>

    <!-- Tabs -->
    <div class="mb-5" x-data="{ tab: 'discover' }">
        <div class="flex rounded-2xl bg-black/5 p-1 dark:bg-white/5">
            <button @click="tab = 'discover'" class="flex-1 rounded-xl py-2.5 text-sm font-bold transition" :class="tab === 'discover' ? 'bg-white shadow dark:bg-midnight-800' : 'text-midnight-900/50 dark:text-cream/50'">Discover</button>
            <button @click="tab = 'reading'" class="flex-1 rounded-xl py-2.5 text-sm font-bold transition" :class="tab === 'reading' ? 'bg-white shadow dark:bg-midnight-800' : 'text-midnight-900/50 dark:text-cream/50'">My reading list</button>
        </div>

        <!-- Discover -->
        <div x-show="tab === 'discover'" x-cloak class="mt-4 w-full">
            <div class="mb-3 flex gap-2">
                @foreach (['all' => 'All', 'paper' => 'Papers', 'book' => 'Books', 'article' => 'Articles'] as $k => $label)
                    <button wire:click="$set('filter', '{{ $k }}')" class="chip transition {{ $filter === $k ? 'bg-violet text-white' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="space-y-3">
                @forelse ($recommendations as $item)
                    <div class="card animate-pop p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1">
                                <div class="mb-1 flex items-center gap-2 text-xs">
                                    <span class="chip bg-violet/10 text-violet capitalize">{{ $item->type }}</span>
                                    @if ($item->author)<span class="text-midnight-900/40 dark:text-cream/40">{{ $item->author }}</span>@endif
                                </div>
                                <h3 class="font-bold leading-snug">{{ $item->title }}</h3>
                                <p class="mt-1 text-sm text-midnight-900/60 dark:text-cream/60">{{ $item->summary }}</p>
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
                            <button wire:click="save({{ $item->id }})" class="btn-soft text-sm">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                Save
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
                    <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">No recommendations yet.</div>
                @endforelse
            </div>
        </div>

        <!-- Reading list -->
        <div x-show="tab === 'reading'" x-cloak class="mt-4 w-full">
            <div class="mb-3 flex gap-2">
                @foreach (['all' => 'All', 'to_read' => 'To read', 'reading' => 'Reading', 'done' => 'Done'] as $k => $label)
                    <button wire:click="$set('readingFilter', '{{ $k }}')" class="chip transition {{ $readingFilter === $k ? 'bg-violet text-white' : 'bg-black/5 text-midnight-900/60 dark:bg-white/5 dark:text-cream/60' }}">{{ $label }}</button>
                @endforeach
            </div>
            <div class="space-y-3">
                @forelse ($readingList as $item)
                    <div class="card p-4">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex-1">
                                <h3 class="font-bold leading-snug">{{ $item->title }}</h3>
                                @if ($item->author)<p class="text-xs text-midnight-900/40 dark:text-cream/40">{{ $item->author }}</p>@endif
                            </div>
                            <button wire:click="remove({{ $item->id }})" wire:confirm="Remove from list?" class="grid h-8 w-8 shrink-0 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Remove">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                            </button>
                        </div>

                        <div class="mt-3 flex items-center gap-2">
                            <button wire:click="setStatus({{ $item->id }}, 'to_read')" class="chip transition {{ $item->status === 'to_read' ? 'bg-amber/20 text-amber' : 'bg-black/5 dark:bg-white/5' }}">To read</button>
                            <button wire:click="setStatus({{ $item->id }}, 'reading')" class="chip transition {{ $item->status === 'reading' ? 'bg-violet/20 text-violet' : 'bg-black/5 dark:bg-white/5' }}">Reading</button>
                            <button wire:click="setStatus({{ $item->id }}, 'done')" class="chip transition {{ $item->status === 'done' ? 'bg-teal/20 text-teal' : 'bg-black/5 dark:bg-white/5' }}">Done</button>
                        </div>

                        <div class="mt-3">
                            <div class="mb-1 flex items-center justify-between text-xs text-midnight-900/50 dark:text-cream/50">
                                <span>Progress</span><span>{{ $item->progress }}%</span>
                            </div>
                            <input type="range" min="0" max="100" step="5" value="{{ $item->progress }}" wire:change="setProgress({{ $item->id }}, $event.target.value)" class="w-full accent-violet">
                        </div>
                    </div>
                @empty
                    <div class="card p-8 text-center text-midnight-900/50 dark:text-cream/50">
                        <div class="text-4xl">📚</div>
                        <p class="mt-2 font-semibold">Your reading list is empty</p>
                        <p class="text-sm">Save items from Discover to track them here.</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
