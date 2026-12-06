<?php

use App\Models\ReadingItem;
use App\Services\RecommendationService;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public string $filter = 'all';
    public string $readingFilter = 'all';
    public string $search = '';
    public ?string $lastRefreshedAt = null;
    public array $hackerNews = [];

    // Add custom reading item form
    public string $newTitle = '';
    public string $newType = 'article';
    public string $newUrl = '';
    public string $newAuthor = '';

    public function mount(RecommendationService $service): void
    {
        $cached = cache('recommendations_refreshed_at_' . auth()->id());
        $this->lastRefreshedAt = $cached ? Carbon::parse($cached)->toIso8601String() : null;

        if (!$cached || now()->diffInHours(Carbon::parse($cached)) >= 24) {
            $count = ReadingItem::where('user_id', auth()->id())->where('is_recommendation', true)->count();
            if ($count === 0) {
                $service->refresh();
                $updated = cache('recommendations_refreshed_at_' . auth()->id());
                $this->lastRefreshedAt = $updated ? Carbon::parse($updated)->toIso8601String() : now()->toIso8601String();
            }
        }
        $this->hackerNews = $service->frontPageHackerNews();
    }

    public function refreshRecommendations(RecommendationService $service): void
    {
        $service->refresh();
        $updated = cache('recommendations_refreshed_at_' . auth()->id());
        $this->lastRefreshedAt = $updated ? Carbon::parse($updated)->toIso8601String() : now()->toIso8601String();
        $this->hackerNews = $service->frontPageHackerNews(forceRefresh: true);
    }

    public function refreshHackerNews(RecommendationService $service): void
    {
        $this->hackerNews = $service->frontPageHackerNews(forceRefresh: true);
    }

    public function saveHackerNews(string $title, string $url, string $author, int $points, int $comments): void
    {
        $existing = ReadingItem::where('user_id', auth()->id())
            ->where('source_url', $url)
            ->first();

        if ($existing) {
            $existing->update(['is_saved' => true]);
            return;
        }

        ReadingItem::create([
            'user_id' => auth()->id(),
            'title' => mb_substr($title, 0, 255),
            'summary' => "Hacker News · {$points} points · {$comments} comments",
            'source_url' => $url,
            'author' => $author,
            'type' => 'article',
            'tags' => ['hackernews', 'yc'],
            'status' => 'to_read',
            'progress' => 0,
            'is_saved' => true,
            'is_recommendation' => false,
        ]);
    }

    public function unsaveByUrl(string $url): void
    {
        $item = ReadingItem::where('user_id', auth()->id())
            ->where('source_url', $url)
            ->first();

        if ($item) {
            if ($item->is_recommendation) {
                $item->update(['is_saved' => false]);
            } else {
                $item->delete();
            }
        }
    }

    public function recommendations()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_recommendation', true)
            ->when($this->filter !== 'all', fn ($q) => $q->where('type', $this->filter))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                    ->orWhere('summary', 'like', '%' . $this->search . '%')
                    ->orWhere('author', 'like', '%' . $this->search . '%');
            }))
            ->orderByDesc('created_at')
            ->get();
    }

    public function readingList()
    {
        return ReadingItem::where('user_id', auth()->id())
            ->where('is_saved', true)
            ->when($this->readingFilter !== 'all', fn ($q) => $q->where('status', $this->readingFilter))
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('title', 'like', '%' . $this->search . '%')
                    ->orWhere('summary', 'like', '%' . $this->search . '%')
                    ->orWhere('author', 'like', '%' . $this->search . '%');
            }))
            ->orderByDesc('created_at')
            ->get();
    }

    public function save(int $id): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $item->update([
            'is_saved' => true,
            'status' => $item->status ?: 'to_read',
        ]);
    }

    public function unsave(int $id): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        if ($item->is_recommendation) {
            $item->update(['is_saved' => false]);
        } else {
            $item->delete();
        }
    }

    public function addCustomItem(): void
    {
        $this->validate([
            'newTitle' => 'required|string|max:200',
            'newType' => 'required|in:article,book,paper',
            'newUrl' => 'nullable|url|max:500',
            'newAuthor' => 'nullable|string|max:120',
        ]);

        ReadingItem::create([
            'user_id' => auth()->id(),
            'title' => trim($this->newTitle),
            'type' => $this->newType,
            'source_url' => $this->newUrl ? trim($this->newUrl) : null,
            'author' => $this->newAuthor ? trim($this->newAuthor) : null,
            'status' => 'to_read',
            'progress' => 0,
            'is_saved' => true,
            'is_recommendation' => false,
        ]);

        $this->reset(['newTitle', 'newUrl', 'newAuthor']);
        $this->newType = 'article';
        $this->dispatch('item-added');
    }

    public function setStatus(int $id, string $status): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $data = ['status' => $status];
        if ($status === 'done') {
            $data['progress'] = 100;
        } elseif ($status === 'to_read') {
            $data['progress'] = 0;
        } elseif ($status === 'reading' && $item->progress === 0) {
            $data['progress'] = 10;
        }
        $item->update($data);
    }

    public function setProgress(int $id, int $progress): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        $clamped = max(0, min(100, $progress));
        $item->update([
            'progress' => $clamped,
            'status' => $clamped >= 100 ? 'done' : ($clamped > 0 ? 'reading' : 'to_read'),
        ]);
    }

    public function remove(int $id): void
    {
        $item = ReadingItem::where('user_id', auth()->id())->findOrFail($id);
        if ($item->is_recommendation) {
            $item->update(['is_saved' => false]);
        } else {
            $item->delete();
        }
    }

    public function with(): array
    {
        $recommendations = $this->recommendations();
        $readingList = $this->readingList();
        $baseSaved = ReadingItem::where('user_id', auth()->id())->where('is_saved', true);
        $savedUrls = (clone $baseSaved)->whereNotNull('source_url')->pluck('source_url')->flip();

        $filteredHn = collect($this->hackerNews)
            ->when($this->search, function ($col) {
                $q = mb_strtolower($this->search);
                return $col->filter(fn ($s) => str_contains(mb_strtolower($s['title']), $q) || str_contains(mb_strtolower($s['author']), $q));
            })
            ->values();

        return [
            'recommendations' => $recommendations,
            'readingList' => $readingList,
            'hackerNewsStories' => $filteredHn,
            'savedUrls' => $savedUrls,
            'totalSaved' => (clone $baseSaved)->count(),
            'readingCount' => (clone $baseSaved)->where('status', 'reading')->count(),
            'doneCount' => (clone $baseSaved)->where('status', 'done')->count(),
            'lastRefreshed' => $this->lastRefreshedAt ? Carbon::parse($this->lastRefreshedAt) : null,
        ];
    }
}; ?>

<div x-data="{ tab: 'discover', showAdd: false, toast: '' }"
     @item-added.window="showAdd = false; tab = 'reading'; toast = 'Added to your reading list'; setTimeout(() => toast = '', 3000)">

    <!-- Header -->
    <header class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">Discovery</h1>
            <p class="text-sm text-on-surface-variant/65 dark:text-inverse-on-surface/55">Curated papers, books, and articles for deep growth.</p>
        </div>
        <div class="flex items-center gap-2">
            <button @click="showAdd = !showAdd" class="btn-soft px-3.5 py-2.5 text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Add item
            </button>
            <button wire:click="refreshRecommendations"
                    wire:loading.attr="disabled"
                    wire:target="refreshRecommendations"
                    class="btn-primary px-3.5 py-2.5 text-sm">
                <svg wire:loading.remove wire:target="refreshRecommendations" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M1 4v6h6M23 20v-6h-6"/><path d="M20.49 9A9 9 0 0 0 5.64 5.64L1 10m22 4-4.64 4.36A9 9 0 0 1 3.51 15"/></svg>
                <svg wire:loading wire:target="refreshRecommendations" class="h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
                <span wire:loading.remove wire:target="refreshRecommendations" class="hidden sm:inline">Refresh</span>
                <span wire:loading wire:target="refreshRecommendations" class="hidden sm:inline">Refreshing…</span>
            </button>
        </div>
    </header>

    <!-- Add Custom Item Drawer -->
    <div x-show="showAdd" x-cloak x-transition class="card mb-5 p-5">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wider text-on-surface-variant/60 dark:text-inverse-on-surface/50">Add to reading list</h2>
            <button @click="showAdd = false" class="rounded-lg p-1 text-on-surface-variant/50 hover:bg-black/5 dark:hover:bg-white/10" aria-label="Close">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <form wire:submit="addCustomItem" class="grid grid-cols-1 gap-3 sm:grid-cols-12">
            <div class="sm:col-span-6">
                <input wire:model="newTitle" type="text" placeholder="Title (e.g. Deep Work)" class="input py-2.5 text-sm" required>
                @error('newTitle') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3">
                <select wire:model="newType" class="input py-2.5 text-sm">
                    <option value="article">Article</option>
                    <option value="book">Book</option>
                    <option value="paper">Paper</option>
                </select>
            </div>
            <div class="sm:col-span-3">
                <input wire:model="newAuthor" type="text" placeholder="Author (optional)" class="input py-2.5 text-sm">
            </div>
            <div class="sm:col-span-9">
                <input wire:model="newUrl" type="url" placeholder="https://... (optional link)" class="input py-2.5 text-sm">
                @error('newUrl') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-3">
                <button type="submit" class="btn-primary w-full py-2.5 text-sm">Save to list</button>
            </div>
        </form>
    </div>

    <!-- Toast -->
    <div x-show="toast" x-cloak x-transition
         class="mb-4 flex items-center justify-between rounded-2xl border border-teal/30 bg-teal/10 px-4 py-2.5 text-sm font-medium text-teal dark:bg-teal/15">
        <div class="flex items-center gap-2">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
            <span x-text="toast"></span>
        </div>
        <button @click="toast = ''" class="rounded-lg p-1 hover:bg-teal/15" aria-label="Dismiss">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Navigation Bar: Tabs + Search -->
    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex rounded-2xl bg-black/5 p-1 dark:bg-white/5 sm:w-auto">
            <button @click="tab = 'discover'"
                    class="flex-1 sm:flex-initial rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition"
                    :class="tab === 'discover' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                Discover <span class="ml-1 text-xs font-medium opacity-60">{{ $recommendations->count() }}</span>
            </button>
            <button @click="tab = 'hn'"
                    class="flex-1 sm:flex-initial rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition"
                    :class="tab === 'hn' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                Hacker News <span class="ml-1 text-xs font-medium opacity-60">{{ $hackerNewsStories->count() }}</span>
            </button>
            <button @click="tab = 'reading'"
                    class="flex-1 sm:flex-initial rounded-xl px-4 py-2 text-xs sm:text-sm font-bold transition"
                    :class="tab === 'reading' ? 'bg-white text-on-surface shadow-sm dark:bg-midnight-800 dark:text-inverse-on-surface' : 'text-on-surface-variant/60 dark:text-inverse-on-surface/50'">
                Reading list <span class="ml-1 text-xs font-medium opacity-60">{{ $totalSaved }}</span>
            </button>
        </div>

        <div class="relative w-full sm:w-64">
            <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-on-surface-variant/40 dark:text-inverse-on-surface/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
            <input wire:model.live.debounce.250ms="search" type="search" placeholder="Search title, author, topic…" class="input h-10 w-full py-0 pl-9 text-sm">
        </div>
    </div>

    <!-- Discover Tab -->
    <section x-show="tab === 'discover'" x-cloak>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['all' => 'All', 'paper' => 'Papers', 'book' => 'Books', 'article' => 'Articles'] as $k => $label)
                    <button wire:click="$set('filter', '{{ $k }}')"
                            class="chip px-3 py-1.5 transition {{ $filter === $k ? 'bg-violet text-white shadow-sm' : 'bg-black/5 text-on-surface-variant/70 hover:bg-black/10 dark:bg-white/5 dark:text-inverse-on-surface/60 dark:hover:bg-white/10' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <span class="text-xs text-on-surface-variant/50 dark:text-inverse-on-surface/40">
                @if ($lastRefreshed)
                    Updated {{ $lastRefreshed->diffForHumans() }}
                @else
                    Daily curated picks
                @endif
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @forelse ($recommendations as $item)
                <article class="card animate-pop flex flex-col justify-between p-5" wire:key="rec-{{ $item->id }}">
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                            <span class="chip capitalize {{ $item->type === 'book' ? 'bg-amber/15 text-amber' : ($item->type === 'paper' ? 'bg-violet/15 text-violet dark:text-violet-light' : 'bg-teal/15 text-teal') }}">
                                {{ $item->type }}
                            </span>
                            @if ($item->author)
                                <span class="truncate text-on-surface-variant/55 dark:text-inverse-on-surface/45">{{ $item->author }}</span>
                            @endif
                        </div>

                        <h3 class="text-base font-bold leading-snug text-on-surface dark:text-inverse-on-surface">{{ $item->title }}</h3>

                        @if ($item->summary)
                            <p class="mt-1.5 text-sm leading-relaxed text-on-surface-variant/70 dark:text-inverse-on-surface/60 line-clamp-3">{{ $item->summary }}</p>
                        @endif

                        @if ($item->tags)
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                @foreach ($item->tags as $tag)
                                    <span class="rounded-full bg-black/[0.04] px-2.5 py-0.5 text-[11px] font-medium text-on-surface-variant/70 dark:bg-white/[0.06] dark:text-inverse-on-surface/60">#{{ $tag }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="mt-4 flex items-center justify-between gap-2 border-t border-black/5 pt-3 dark:border-white/10">
                        @if ($item->is_saved)
                            <button wire:click="unsave({{ $item->id }})"
                                    class="btn bg-teal/15 px-3.5 py-2 text-xs font-semibold text-teal hover:bg-teal/25">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
                                Saved
                            </button>
                        @else
                            <button wire:click="save({{ $item->id }})"
                                    @click="toast = 'Saved to your reading list'; setTimeout(() => toast = '', 2500)"
                                    class="btn-soft px-3.5 py-2 text-xs">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                Save
                            </button>
                        @endif

                        @if ($item->source_url)
                            @php $host = parse_url($item->source_url, PHP_URL_HOST); @endphp
                            <a href="{{ $item->source_url }}" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-on-surface-variant/70 transition hover:bg-black/5 hover:text-violet dark:text-inverse-on-surface/60 dark:hover:bg-white/10 dark:hover:text-violet-light">
                                <span>{{ $host ? str_replace('www.', '', $host) : 'Open' }}</span>
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="card col-span-full p-10 text-center">
                    <div class="text-4xl">🔍</div>
                    <p class="mt-2 font-bold text-on-surface dark:text-inverse-on-surface">{{ $search ? 'No matching recommendations' : 'No recommendations yet' }}</p>
                    <p class="mt-1 text-sm text-on-surface-variant/60 dark:text-inverse-on-surface/50">{{ $search ? 'Try clearing your search or switching filters.' : 'Click Refresh to fetch curated picks.' }}</p>
                </div>
            @endforelse
        </div>
    </section>

    <!-- Hacker News (Y Combinator) Tab -->
    <section x-show="tab === 'hn'" x-cloak>
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="grid h-6 w-6 place-items-center rounded-md bg-orange-500 text-xs font-extrabold text-white">Y</span>
                <span class="text-sm font-bold text-on-surface dark:text-inverse-on-surface">Hacker News Front Page</span>
            </div>
            <button wire:click="refreshHackerNews"
                    wire:loading.attr="disabled"
                    wire:target="refreshHackerNews"
                    class="btn-soft px-3 py-1.5 text-xs">
                <span wire:loading.remove wire:target="refreshHackerNews">Refresh HN</span>
                <span wire:loading wire:target="refreshHackerNews">Loading…</span>
            </button>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @forelse ($hackerNewsStories as $story)
                @php
                    $isSavedHn = $savedUrls->has($story['url']);
                    $host = parse_url($story['url'], PHP_URL_HOST);
                @endphp
                <article class="card animate-pop flex flex-col justify-between p-5" wire:key="hn-{{ $story['id'] ?: md5($story['title']) }}">
                    <div>
                        <div class="mb-2 flex items-center justify-between gap-2 text-xs">
                            <span class="chip bg-orange-500/15 text-orange-600 dark:text-orange-400">
                                ▲ {{ $story['points'] }} pts
                            </span>
                            <span class="truncate text-on-surface-variant/55 dark:text-inverse-on-surface/45">
                                by {{ $story['author'] }} · {{ $story['comments'] }} comments
                            </span>
                        </div>
                        <h3 class="text-base font-bold leading-snug text-on-surface dark:text-inverse-on-surface">
                            {{ $story['title'] }}
                        </h3>
                    </div>

                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-black/5 pt-3 dark:border-white/10">
                        @if ($isSavedHn)
                            <button wire:click="unsaveByUrl({{ Js::from($story['url']) }})"
                                    class="btn bg-teal/15 px-3.5 py-2 text-xs font-semibold text-teal hover:bg-teal/25">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M20 6 9 17l-5-5"/></svg>
                                Saved
                            </button>
                        @else
                            <button wire:click="saveHackerNews({{ Js::from($story['title']) }}, {{ Js::from($story['url']) }}, {{ Js::from($story['author']) }}, {{ $story['points'] }}, {{ $story['comments'] }})"
                                    @click="toast = 'Saved to your reading list'; setTimeout(() => toast = '', 2500)"
                                    class="btn-soft px-3.5 py-2 text-xs">
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/></svg>
                                Save
                            </button>
                        @endif

                        <div class="flex items-center gap-2">
                            @if ($story['hn_url'])
                                <a href="{{ $story['hn_url'] }}" target="_blank" rel="noopener"
                                   class="rounded-xl px-2.5 py-1.5 text-xs font-semibold text-orange-600/80 transition hover:bg-orange-500/10 dark:text-orange-400/80">
                                    Discuss
                                </a>
                            @endif
                            @if ($story['url'])
                                <a href="{{ $story['url'] }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 rounded-xl px-2.5 py-1.5 text-xs font-semibold text-on-surface-variant/70 transition hover:bg-black/5 hover:text-violet dark:text-inverse-on-surface/60 dark:hover:bg-white/10 dark:hover:text-violet-light">
                                    <span>{{ $host ? str_replace('www.', '', $host) : 'Open' }}</span>
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="card col-span-full p-10 text-center">
                    <div class="text-4xl">🟠</div>
                    <p class="mt-2 font-bold text-on-surface dark:text-inverse-on-surface">{{ $search ? 'No matching Hacker News stories' : 'Could not load Hacker News' }}</p>
                    <p class="mt-1 text-sm text-on-surface-variant/60 dark:text-inverse-on-surface/50">{{ $search ? 'Try clearing your search.' : 'Click Refresh HN to try again.' }}</p>
                </div>
            @endforelse
        </div>
    </section>

    <!-- Reading List Tab -->
    <section x-show="tab === 'reading'" x-cloak>
        <!-- Compact Stats + Filters -->
        <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                @foreach (['all' => 'All', 'to_read' => 'To read', 'reading' => 'Reading', 'done' => 'Done'] as $k => $label)
                    <button wire:click="$set('readingFilter', '{{ $k }}')"
                            class="chip px-3 py-1.5 transition {{ $readingFilter === $k ? 'bg-violet text-white shadow-sm' : 'bg-black/5 text-on-surface-variant/70 hover:bg-black/10 dark:bg-white/5 dark:text-inverse-on-surface/60 dark:hover:bg-white/10' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold">
                <span class="text-amber">{{ $readingCount }} reading</span>
                <span class="text-teal">{{ $doneCount }} done</span>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            @forelse ($readingList as $item)
                <article class="card animate-pop flex flex-col justify-between p-5" wire:key="rd-{{ $item->id }}">
                    <div>
                        <div class="mb-2 flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2 text-xs">
                                <span class="chip capitalize {{ $item->type === 'book' ? 'bg-amber/15 text-amber' : ($item->type === 'paper' ? 'bg-violet/15 text-violet dark:text-violet-light' : 'bg-teal/15 text-teal') }}">
                                    {{ $item->type }}
                                </span>
                                @if ($item->author)
                                    <span class="truncate text-on-surface-variant/55 dark:text-inverse-on-surface/45">{{ $item->author }}</span>
                                @endif
                            </div>
                            <button wire:click="remove({{ $item->id }})" wire:confirm="Remove from your reading list?"
                                    class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-on-surface-variant/40 transition hover:bg-red-500/10 hover:text-red-400"
                                    aria-label="Remove">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <h3 class="text-base font-bold leading-snug text-on-surface dark:text-inverse-on-surface">{{ $item->title }}</h3>
                        @if ($item->summary)
                            <p class="mt-1.5 text-sm text-on-surface-variant/70 dark:text-inverse-on-surface/60 line-clamp-2">{{ $item->summary }}</p>
                        @endif
                    </div>

                    <div class="mt-4 space-y-3 border-t border-black/5 pt-3 dark:border-white/10">
                        <!-- Progress bar + slider -->
                        <div>
                            <div class="mb-1.5 flex items-center justify-between text-xs">
                                <span class="font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Progress</span>
                                <span class="font-bold tabular-nums {{ $item->progress >= 100 ? 'text-teal' : 'text-violet dark:text-violet-light' }}">{{ $item->progress }}%</span>
                            </div>
                            <input type="range" min="0" max="100" step="5"
                                   value="{{ $item->progress }}"
                                   wire:change="setProgress({{ $item->id }}, $event.target.value)"
                                   class="h-1.5 w-full cursor-pointer accent-violet">
                        </div>

                        <!-- Status pills + Source link -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex items-center gap-1">
                                <button wire:click="setStatus({{ $item->id }}, 'to_read')"
                                        class="chip text-[11px] transition {{ $item->status === 'to_read' ? 'bg-amber/15 text-amber font-semibold ring-1 ring-amber/30' : 'bg-black/5 text-on-surface-variant/60 dark:bg-white/5 dark:text-inverse-on-surface/50' }}">
                                    To read
                                </button>
                                <button wire:click="setStatus({{ $item->id }}, 'reading')"
                                        class="chip text-[11px] transition {{ $item->status === 'reading' ? 'bg-violet/15 text-violet font-semibold ring-1 ring-violet/30 dark:text-violet-light' : 'bg-black/5 text-on-surface-variant/60 dark:bg-white/5 dark:text-inverse-on-surface/50' }}">
                                    Reading
                                </button>
                                <button wire:click="setStatus({{ $item->id }}, 'done')"
                                        class="chip text-[11px] transition {{ $item->status === 'done' ? 'bg-teal/15 text-teal font-semibold ring-1 ring-teal/30' : 'bg-black/5 text-on-surface-variant/60 dark:bg-white/5 dark:text-inverse-on-surface/50' }}">
                                    Done
                                </button>
                            </div>

                            @if ($item->source_url)
                                @php $host = parse_url($item->source_url, PHP_URL_HOST); @endphp
                                <a href="{{ $item->source_url }}" target="_blank" rel="noopener"
                                   class="inline-flex items-center gap-1 text-xs font-semibold text-violet/80 hover:text-violet dark:text-violet-light/80 dark:hover:text-violet-light">
                                    <span>{{ $host ? str_replace('www.', '', $host) : 'Open' }}</span>
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M7 17 17 7M7 7h10v10"/></svg>
                                </a>
                            @endif
                        </div>
                    </div>
                </article>
            @empty
                <div class="card col-span-full p-10 text-center">
                    <div class="text-4xl">📚</div>
                    <p class="mt-2 font-bold text-on-surface dark:text-inverse-on-surface">Your reading list is empty</p>
                    <p class="mt-1 text-sm text-on-surface-variant/60 dark:text-inverse-on-surface/50">Save recommendations from Discover or add your own item above.</p>
                    <button @click="tab = 'discover'" class="btn-soft mt-4 text-sm">Browse Discover</button>
                </div>
            @endforelse
        </div>
    </section>
</div>
