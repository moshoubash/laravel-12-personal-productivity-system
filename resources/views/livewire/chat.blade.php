<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public ?int $conversationId = null;
    public string $prompt = '';
    public string $model = 'openai/gpt-4o-mini';
    public bool $isStreaming = false;

    public function mount(): void
    {
        $setting = Auth::user()->setting;
        if ($setting?->default_model) {
            $this->model = $setting->default_model;
        }
        $first = Auth::user()->conversations()->latest()->first();
        if ($first) {
            $this->conversationId = $first->id;
            $this->model = $first->model;
        }
    }

    public function conversations()
    {
        return Auth::user()->conversations()->latest()->get();
    }

    public function messages()
    {
        if (!$this->conversationId) {
            return collect();
        }

        return Conversation::where('user_id', Auth::id())
            ->find($this->conversationId)
            ?->messages()
            ->where(fn ($q) => $q->where('role', '!=', 'assistant')->orWhere('content', '!=', ''))
            ->get() ?? collect();
    }

    public function selectConversation(int $id): void
    {
        $conv = Conversation::where('user_id', Auth::id())->findOrFail($id);
        $this->conversationId = $conv->id;
        $this->model = $conv->model;
    }

    public function newConversation(): void
    {
        $conv = Auth::user()->conversations()->create([
            'title' => 'New conversation',
            'model' => $this->model,
        ]);
        $this->conversationId = $conv->id;
    }

    public function deleteConversation(int $id): void
    {
        Conversation::where('user_id', Auth::id())->findOrFail($id)->delete();
        if ($this->conversationId === $id) {
            $next = Auth::user()->conversations()->latest()->first();
            $this->conversationId = $next?->id;
            $this->model = $next?->model ?? $this->model;
        }
    }

    public function switchModel(string $model): void
    {
        $this->model = $model;
        if ($this->conversationId) {
            Conversation::where('user_id', Auth::id())->findOrFail($this->conversationId)->update(['model' => $model]);
        }
    }

    #[On('send-message')]
    public function send(?string $message = null, ?string $model = null): void
    {
        $text = trim($message ?? $this->prompt);
        if ($text === '') {
            return;
        }

        $service = new OpenRouterService();

        if (!$service->isConfigured()) {
            $this->dispatch('shownotice', 'Add your OpenRouter API key in Settings to start chatting.');

            return;
        }

        if ($model) {
            $this->model = $model;
        }

        if (!$this->conversationId) {
            $this->newConversation();
        }

        $conversation = Conversation::where('user_id', Auth::id())->findOrFail($this->conversationId);
        $conversation->update([
            'model' => $this->model,
            'title' => $conversation->messages()->count() === 0 ? Str::limit($text, 40) : $conversation->title,
        ]);

        $userMessage = $conversation->messages()->create([
            'user_id' => Auth::id(),
            'role' => 'user',
            'content' => $text,
            'model' => $this->model,
        ]);

        $this->prompt = '';
        $this->isStreaming = true;
        $this->dispatch('message-added');

        $user = Auth::user();
        $todaySeconds = $user->pomodoroSessions()->whereDate('started_at', today())->where('type', 'focus')->where('completed', true)->sum('duration_seconds');

        $openTasks = $user->tasks()->whereNull('parent_id')->where('is_done', false)->orderBy('priority')->orderBy('due_date')->get();
        $doneTasksToday = $user->tasks()->where('is_done', true)->whereDate('completed_at', today())->count();

        $goals = $user->goals()->where('status', '!=', 'archived')->with('milestones')->get();
        $habits = $user->habits()->with(['logs' => fn ($q) => $q->where('logged_date', today())])->get();

        $taskList = $openTasks->map(fn ($t) => '- ' . $t->title . ' [' . $t->priority . ']' . ($t->lifeArea ? ' (' . $t->lifeArea->name . ')' : '') . ($t->due_date ? ' — due ' . $t->due_date->format('M j') : ''))->join("\n");

        $habitList = $habits->map(fn ($h) => '- ' . $h->name . ' (' . ($h->logs->isNotEmpty() ? 'done today' : 'not done today') . ')')->join("\n");

        $goalList = $goals->map(fn ($g) => '- ' . $g->title . ' (' . $g->progress . '% complete' . ($g->lifeArea ? ', ' . $g->lifeArea->name : '') . ')')->join("\n");

        $todayFocus = $todaySeconds ? round($todaySeconds / 60) . ' min' : 'none yet';

        $systemPrompt = <<<SYSTEM
You are an AI productivity assistant integrated into **Celestial**, a task and focus management platform. Your role is to help the user be more productive, organized, and focused by analyzing their actual data and providing personalized, actionable advice.

**User context:**
- Name: {$user->name}
- Today's focus minutes: {$todayFocus}
- Tasks completed today: {$doneTasksToday}

**Current open tasks:**
{$taskList}

**Habits (today's status):**
{$habitList}

**Active goals & progress:**
{$goalList}

**Platform features available:** tasks, goals & milestones, habits (daily tracking), pomodoro focus timer, reading discovery, AI chat

**Response guidelines:**
- Keep answers concise and actionable — 2-5 sentences unless the user explicitly asks for detail.
- Be professional, warm, and direct. No fluff or excessive formatting.
- Analyze and reference the user's actual tasks, habits, and goals listed above when making suggestions.
- If the user's task list is empty, acknowledge their progress and suggest planning ahead.
- Suggest realistic priorities, highlight overdue or high-priority tasks, and recommend focus sessions for deep work.
- For habits, encourage streaks and suggest which habits to prioritize based on today's status.
- Never make up specific data — use only what is provided above.
- If the user asks to navigate or perform actions, guide them to the appropriate page on the platform.
SYSTEM;

        $history = $conversation->messages()
            ->where('id', '!=', $userMessage->id)
            ->where('content', '!=', '')
            ->get();

        $apiMessages = $history->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])
            ->prepend(['role' => 'system', 'content' => $systemPrompt])
            ->push(['role' => 'user', 'content' => $text])
            ->toArray();

        $assistant = $conversation->messages()->create([
            'user_id' => Auth::id(),
            'role' => 'assistant',
            'content' => '',
            'model' => $this->model,
        ]);

        $full = '';
        foreach ($service->stream($this->model, $apiMessages) as $chunk) {
            $full .= $chunk;
            $this->stream(to: 'streamed', content: $chunk, replace: false);
        }

        if (trim($full) === '') {
            $assistant->delete();
            $this->dispatch('shownotice', 'No response received. Check your OpenRouter API key or try another model.');
        } else {
            $assistant->update(['content' => $full]);
        }

        $this->isStreaming = false;
        $this->dispatch('stream-done');
    }

    public function md(string $text): string
    {
        return Str::markdown($text);
    }

    public function models(): array
    {
        return OpenRouterService::MODELS;
    }

    public function with(): array
    {
        $conversations = $this->conversations();

        return [
            'conversations' => $conversations,
            'activeConversation' => $conversations->firstWhere('id', $this->conversationId),
            'messages' => $this->messages(),
            'models' => $this->models(),
            'configured' => (new OpenRouterService())->isConfigured(),
        ];
    }
}; ?>

<div class="flex h-[calc(100dvh-10.5rem)] lg:h-[calc(100dvh-6rem)] flex-col"
     x-data="{
        mobileSidebar: false,
        search: '',
        notice: '',
        scroll() {
            $nextTick(() => {
                const el = document.getElementById('chat-scroll');
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
        resetInput() {
            const ta = document.getElementById('chat-input');
            if (ta) ta.style.height = 'auto';
        }
     }"
     @message-added.window="scroll(); resetInput()"
     @stream-done.window="scroll()"
     @shownotice.window="notice = $event.detail; setTimeout(() => notice = '', 5000)">

    <!-- Header -->
    <header class="mb-4 flex items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-2.5">
            <button @click="mobileSidebar = true"
                    class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-black/5 text-on-surface-variant hover:bg-black/10 dark:bg-white/5 dark:text-inverse-on-surface/80 dark:hover:bg-white/10 lg:hidden"
                    aria-label="Open conversations">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <div class="min-w-0">
                <h1 class="truncate text-xl sm:text-2xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">
                    {{ $activeConversation?->title ?? 'AI Chat' }}
                </h1>
                <p class="text-xs text-on-surface-variant/60 dark:text-inverse-on-surface/50">Celestial Assistant · Context-aware</p>
            </div>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            <select wire:model.live="model" wire:change="switchModel($event.target.value)"
                    class="input w-auto max-w-[160px] sm:max-w-xs py-2 pr-8 text-xs sm:text-sm font-medium"
                    aria-label="Select AI model">
                @foreach ($models as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <button wire:click="newConversation"
                    class="btn-soft px-3 py-2 text-xs sm:text-sm lg:hidden"
                    aria-label="New chat">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
            </button>
        </div>
    </header>

    <!-- Inline Notice Toast -->
    <div x-show="notice" x-cloak x-transition
         class="mb-3 flex items-center justify-between gap-3 rounded-2xl border border-amber/30 bg-amber/10 px-4 py-2.5 text-xs sm:text-sm font-medium text-amber dark:bg-amber/15">
        <span x-text="notice"></span>
        <button @click="notice = ''" class="rounded-lg p-1 hover:bg-amber/15" aria-label="Dismiss">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
        </button>
    </div>

    <!-- Mobile Sidebar Drawer -->
    <div x-show="mobileSidebar" x-cloak class="fixed inset-0 z-50 lg:hidden">
        <div x-show="mobileSidebar" x-transition.opacity @click="mobileSidebar = false"
             class="fixed inset-0 bg-midnight-950/60 backdrop-blur-xs"></div>
        <aside x-show="mobileSidebar"
               x-transition:enter="transition ease-out duration-200"
               x-transition:enter-start="-translate-x-full"
               x-transition:enter-end="translate-x-0"
               x-transition:leave="transition ease-in duration-150"
               x-transition:leave-start="translate-x-0"
               x-transition:leave-end="-translate-x-full"
               class="relative z-10 flex h-full w-72 flex-col bg-surface-container-lowest p-4 shadow-2xl dark:bg-midnight-900">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-sm font-bold uppercase tracking-wider text-on-surface-variant/60 dark:text-inverse-on-surface/50">Conversations</span>
                <button @click="mobileSidebar = false" class="grid h-8 w-8 place-items-center rounded-lg hover:bg-black/5 dark:hover:bg-white/10" aria-label="Close">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>
            <button wire:click="newConversation" @click="mobileSidebar = false" class="btn-primary mb-3 w-full py-2.5 text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                New chat
            </button>
            <div class="flex-1 space-y-1 overflow-y-auto no-scrollbar">
                @forelse ($conversations as $conv)
                    <div class="flex items-center gap-1 rounded-xl px-3 py-2.5 transition {{ $conv->id === $conversationId ? 'bg-violet/10 text-violet dark:text-violet-light' : 'text-on-surface-variant hover:bg-black/5 dark:text-inverse-on-surface/70 dark:hover:bg-white/5' }}">
                        <button wire:click="selectConversation({{ $conv->id }})" @click="mobileSidebar = false" class="min-w-0 flex-1 text-left">
                            <p class="truncate text-sm font-medium">{{ $conv->title }}</p>
                            <p class="text-[10px] opacity-50">{{ $conv->updated_at->diffForHumans() }}</p>
                        </button>
                        <button wire:click="deleteConversation({{ $conv->id }})" wire:confirm="Delete this conversation?"
                                class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-red-400 hover:bg-red-500/10" aria-label="Delete">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                @empty
                    <p class="py-8 text-center text-xs text-on-surface-variant/50 dark:text-inverse-on-surface/40">No conversations yet</p>
                @endforelse
            </div>
        </aside>
    </div>

    <!-- Main Workspace -->
    <div class="flex flex-1 gap-4 overflow-hidden">

        <!-- Desktop Sidebar -->
        <aside class="hidden w-64 shrink-0 flex-col rounded-2xl border border-outline-variant/30 bg-surface-container-lowest p-3 dark:border-white/10 dark:bg-midnight-850 lg:flex">
            <button wire:click="newConversation" class="btn-primary mb-3 w-full py-2.5 text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                New chat
            </button>

            @if ($conversations->count() > 3)
                <div class="relative mb-2.5">
                    <svg class="pointer-events-none absolute left-3 top-2.5 h-3.5 w-3.5 text-on-surface-variant/40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    <input type="text" x-model="search" placeholder="Filter chats..."
                           class="w-full rounded-xl bg-black/[0.04] py-2 pl-8 pr-3 text-xs text-on-surface placeholder:text-on-surface-variant/40 focus:outline-none focus:ring-1 focus:ring-violet/40 dark:bg-white/[0.05] dark:text-inverse-on-surface">
                </div>
            @endif

            <div class="flex-1 space-y-1 overflow-y-auto no-scrollbar">
                @forelse ($conversations as $conv)
                    <div x-show="!search || {{ json_encode(strtolower($conv->title)) }}.includes(search.toLowerCase())"
                         class="group flex items-center gap-1 rounded-xl px-3 py-2.5 transition {{ $conv->id === $conversationId ? 'bg-violet/10 text-violet dark:text-violet-light' : 'text-on-surface-variant hover:bg-on-surface/5 dark:text-inverse-on-surface/70 dark:hover:bg-white/5' }}">
                        <button wire:click="selectConversation({{ $conv->id }})" class="flex min-w-0 flex-1 flex-col text-left">
                            <span class="truncate text-sm font-medium">{{ $conv->title }}</span>
                            <span class="text-[10px] opacity-45">{{ $conv->updated_at->diffForHumans() }}</span>
                        </button>
                        <button wire:click="deleteConversation({{ $conv->id }})" wire:confirm="Delete this conversation?"
                                class="grid h-7 w-7 shrink-0 place-items-center rounded-lg text-red-400 opacity-0 transition group-hover:opacity-100 hover:bg-red-500/10"
                                aria-label="Delete">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                @empty
                    <div class="px-3 py-10 text-center text-xs text-on-surface-variant/50 dark:text-inverse-on-surface/40">
                        <div class="mb-1.5 text-2xl">💬</div>
                        <p>No conversations yet</p>
                    </div>
                @endforelse
            </div>
        </aside>

        <!-- Chat Panel -->
        <div class="flex flex-1 flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest dark:border-white/10 dark:bg-midnight-850">
            <!-- Messages Scroll Area -->
            <div id="chat-scroll" class="flex-1 overflow-y-auto px-4 py-6 sm:px-6" x-init="scroll()">
                <div class="mx-auto max-w-3xl space-y-6">
                    @if (!$configured)
                        <div class="mx-auto mt-14 max-w-sm text-center">
                            <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-amber/10">
                                <svg class="h-8 w-8 text-amber" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                            </div>
                            <h2 class="text-xl font-bold text-on-surface dark:text-inverse-on-surface">API key required</h2>
                            <p class="mt-2 text-sm text-on-surface-variant/70 dark:text-inverse-on-surface/60">Add your OpenRouter API key in Settings to start chatting. It's encrypted end-to-end.</p>
                            <a href="{{ route('settings') }}" wire:navigate class="btn-primary mt-5 inline-flex text-sm">Go to Settings</a>
                        </div>

                    @elseif ($messages->count() === 0)
                        <div class="mx-auto mt-8 sm:mt-14 flex max-w-lg flex-col items-center text-center">
                            <div class="mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-gradient-to-br from-primary-container to-violet text-white shadow-lg shadow-violet/20">
                                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M12 3v4M12 17v4M3 12h4M17 12h4"/><path d="m6.3 6.3 2.4 2.4M15.3 15.3l2.4 2.4M17.7 6.3l-2.4 2.4M8.7 15.3l-2.4 2.4"/>
                                </svg>
                            </div>
                            <h2 class="text-2xl font-extrabold tracking-tight text-on-surface dark:text-inverse-on-surface">How can I help you today?</h2>
                            <p class="mt-1.5 text-sm text-on-surface-variant/65 dark:text-inverse-on-surface/55">I can see your tasks, habits, goals, and focus minutes to give tailored advice.</p>

                            <div class="mt-6 grid w-full grid-cols-1 gap-2.5 sm:grid-cols-2">
                                <button @click="$wire.send('Prioritize my open tasks for today')"
                                        class="rounded-2xl border border-black/5 bg-black/[0.02] p-3.5 text-left transition hover:border-violet/30 hover:bg-violet/[0.05] dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-violet/40">
                                    <p class="text-xs font-bold text-violet dark:text-violet-light">Prioritize</p>
                                    <p class="mt-0.5 text-xs text-on-surface-variant/80 dark:text-inverse-on-surface/70">Plan my top tasks for today</p>
                                </button>
                                <button @click="$wire.send('How are my habits and goals looking today?')"
                                        class="rounded-2xl border border-black/5 bg-black/[0.02] p-3.5 text-left transition hover:border-teal/30 hover:bg-teal/[0.05] dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-teal/40">
                                    <p class="text-xs font-bold text-teal">Check-in</p>
                                    <p class="mt-0.5 text-xs text-on-surface-variant/80 dark:text-inverse-on-surface/70">Review my habits &amp; goal progress</p>
                                </button>
                                <button @click="$wire.send('Suggest a 25-minute deep work focus plan')"
                                        class="rounded-2xl border border-black/5 bg-black/[0.02] p-3.5 text-left transition hover:border-amber/30 hover:bg-amber/[0.05] dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-amber/40">
                                    <p class="text-xs font-bold text-amber">Deep work</p>
                                    <p class="mt-0.5 text-xs text-on-surface-variant/80 dark:text-inverse-on-surface/70">Structure a 25m focus session</p>
                                </button>
                                <button @click="$wire.send('Help me brainstorm ideas for my current goals')"
                                        class="rounded-2xl border border-black/5 bg-black/[0.02] p-3.5 text-left transition hover:border-violet/30 hover:bg-violet/[0.05] dark:border-white/10 dark:bg-white/[0.03] dark:hover:border-violet/40">
                                    <p class="text-xs font-bold text-violet dark:text-violet-light">Brainstorm</p>
                                    <p class="mt-0.5 text-xs text-on-surface-variant/80 dark:text-inverse-on-surface/70">Generate fresh ideas for my goals</p>
                                </button>
                            </div>
                        </div>

                    @else
                        @foreach ($messages as $message)
                            <div class="group flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}" wire:key="msg-{{ $message->id }}">
                                <div class="flex max-w-[88%] sm:max-w-[80%] gap-3 {{ $message->role === 'user' ? 'flex-row-reverse' : 'flex-row' }}">
                                    <!-- Avatar -->
                                    <div class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ $message->role === 'user' ? 'bg-violet/15 text-violet dark:text-violet-light' : 'bg-gradient-to-br from-primary-container to-violet text-white shadow-sm' }}">
                                        @if ($message->role === 'user')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                                        @else
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
                                        @endif
                                    </div>

                                    <!-- Bubble -->
                                    <div class="min-w-0">
                                        <div class="rounded-2xl px-4 py-3 {{ $message->role === 'user' ? 'rounded-tr-sm bg-violet text-white shadow-sm' : 'rounded-tl-sm bg-surface-container-low dark:bg-midnight-800' }}">
                                            @if ($message->role === 'user')
                                                <p class="whitespace-pre-wrap text-sm leading-relaxed" dir="auto">{{ $message->content }}</p>
                                            @else
                                                <div class="prose-chat text-sm" dir="auto" wire:ignore>{!! $this->md($message->content) !!}</div>
                                            @endif
                                        </div>

                                        <!-- Meta row -->
                                        <div class="mt-1 flex items-center gap-2 px-1 {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                                            <span class="text-[11px] text-on-surface-variant/45 dark:text-inverse-on-surface/35">{{ $message->created_at->diffForHumans() }}</span>
                                            <button x-data="{ copied: false }"
                                                    @click="navigator.clipboard.writeText({{ json_encode($message->content) }}); copied = true; setTimeout(() => copied = false, 2000)"
                                                    class="grid h-6 w-6 place-items-center rounded-lg text-on-surface-variant/40 sm:opacity-0 transition group-hover:opacity-100 hover:bg-on-surface/5 dark:text-inverse-on-surface/40 dark:hover:bg-white/10"
                                                    aria-label="Copy message">
                                                <svg x-show="!copied" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                                <svg x-show="copied" x-cloak class="h-3.5 w-3.5 text-teal" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    @endif

                    <!-- Live Streaming / Thinking Bubble -->
                    <div wire:loading.flex wire:target="send"
                         class="justify-start"
                         x-data="{ hasContent: false }"
                         x-init="
                            const target = $el.querySelector('[wire\\:stream]');
                            if (target) {
                                const obs = new MutationObserver(() => {
                                    hasContent = target.textContent.trim().length > 0;
                                    scroll();
                                });
                                obs.observe(target, { childList: true, characterData: true, subtree: true });
                            }
                         ">
                        <div class="flex max-w-[88%] sm:max-w-[80%] gap-3">
                            <div class="mt-0.5 grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary-container to-violet text-white shadow-sm">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
                            </div>
                            <div class="rounded-2xl rounded-tl-sm bg-surface-container-low px-4 py-3 dark:bg-midnight-800">
                                <p wire:stream="streamed" class="whitespace-pre-wrap text-sm leading-relaxed" dir="auto"></p>
                                <div x-show="!hasContent" class="flex items-center gap-1.5 py-0.5">
                                    <span class="text-xs font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Thinking</span>
                                    <span class="flex items-center gap-1">
                                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet" style="animation-delay: 0ms"></span>
                                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet" style="animation-delay: 150ms"></span>
                                        <span class="h-1.5 w-1.5 animate-bounce rounded-full bg-violet" style="animation-delay: 300ms"></span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Composer -->
            <div class="border-t border-outline-variant/30 bg-surface-container-lowest/80 px-4 py-3 backdrop-blur-md dark:border-white/10 dark:bg-midnight-850/80">
                <form wire:submit="send(null, '{{ $model }}')" class="mx-auto max-w-3xl">
                    <div class="relative flex items-end rounded-2xl border border-cream-200 bg-surface-container-low/60 p-1.5 transition focus-within:border-violet focus-within:ring-2 focus-within:ring-violet/20 dark:border-white/10 dark:bg-midnight-800">
                        <textarea id="chat-input"
                                  wire:model="prompt"
                                  rows="1"
                                  placeholder="Message Celestial AI…"
                                  class="max-h-36 w-full resize-none bg-transparent px-3 py-2 text-sm text-on-surface placeholder:text-on-surface-variant/40 focus:outline-none dark:text-inverse-on-surface dark:placeholder:text-inverse-on-surface/35"
                                  x-on:keydown.enter="if (!$event.shiftKey) { $event.preventDefault(); $wire.send(null, '{{ $model }}'); }"
                                  x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 144) + 'px'"></textarea>
                        <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="send"
                                class="grid h-9 w-9 shrink-0 place-items-center rounded-xl bg-violet text-white shadow-sm transition hover:bg-violet-light active:scale-95 disabled:pointer-events-none disabled:opacity-40"
                                aria-label="Send message">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>
                            </svg>
                        </button>
                    </div>
                    <p class="mt-1.5 hidden text-center text-[11px] text-on-surface-variant/40 dark:text-inverse-on-surface/30 sm:block">
                        Press Enter to send · Shift + Enter for a new line
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>
