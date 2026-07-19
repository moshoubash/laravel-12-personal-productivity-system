<?php

use App\Models\Conversation;
use App\Models\Message;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public ?int $conversationId = null;
    public string $prompt = '';
    public string $model = 'openai/gpt-4o-mini';
    public bool $sidebar = false;
    public string $streaming = '';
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

        return Conversation::find($this->conversationId)?->messages ?? collect();
    }

    public function selectConversation(int $id): void
    {
        $this->conversationId = $id;
        $conv = Conversation::where('user_id', Auth::id())->findOrFail($id);
        $this->model = $conv->model;
        $this->sidebar = false;
    }

    public function newConversation(): void
    {
        $conv = Auth::user()->conversations()->create([
            'title' => 'New conversation',
            'model' => $this->model,
        ]);
        $this->conversationId = $conv->id;
        $this->sidebar = false;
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

        $systemPrompt = <<<SYSTEM
You are an AI productivity assistant integrated into **Celestial**, a task and focus management platform. Your role is to help the user be more productive, organized, and focused by analyzing their actual data and providing personalized, actionable advice.

**User context:**
- Name: {$user->name}
- Today's focus minutes: " . ($todaySeconds ? round($todaySeconds / 60) . ' min' : 'none yet') . "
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

        $history = $conversation->messages()->where('id', '!=', $userMessage->id)->get();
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

        $assistant->update(['content' => $full]);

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
        return [
            'conversations' => $this->conversations(),
            'messages' => $this->messages(),
            'models' => $this->models(),
            'configured' => (new OpenRouterService())->isConfigured(),
        ];
    }
}; ?>

<div class="flex h-[calc(100vh-9rem)] flex-col"
     x-data="{ scroll() { $nextTick(() => { const el = document.getElementById('chat-scroll'); if (el) el.scrollTop = el.scrollHeight; }) } }"
     @message-added.window="scroll()" @stream-done.window="scroll()">

    <!-- Header -->
    <div class="mb-4 flex items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <button @click="document.getElementById('chat-sidebar').classList.toggle('hidden')" class="btn-ghost h-10 w-10 !px-0 lg:hidden" aria-label="Conversations">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight text-primary-container dark:text-inverse-on-surface">AI Chat</h1>
                <p class="text-xs text-on-surface-variant/60 dark:text-inverse-on-surface/50">Ask questions, brainstorm, and get help</p>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="model" wire:change="switchModel($event.target.value)" class="input w-auto py-2 pr-8 text-sm">
                @foreach ($models as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <button wire:click="newConversation" class="btn-primary text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                New chat
            </button>
        </div>
    </div>

    <div class="flex flex-1 gap-4 overflow-hidden">
        <!-- Sidebar -->
        <aside id="chat-sidebar"
               class="hidden w-64 shrink-0 flex-col overflow-y-auto rounded-2xl border border-outline-variant/30 bg-surface-container-lowest p-3 dark:border-white/10 dark:bg-midnight-850 lg:flex">
            <button wire:click="newConversation" class="btn-soft mb-3 w-full text-sm">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                New conversation
            </button>
            <div class="space-y-1">
                @forelse ($conversations as $conv)
                    <div class="group flex items-center gap-1 rounded-xl px-3 py-2.5 transition {{ $conv->id === $conversationId ? 'bg-violet/10 text-violet' : 'text-on-surface-variant hover:bg-on-surface/5 dark:text-inverse-on-surface/60 dark:hover:bg-white/5' }}">
                        <button wire:click="selectConversation({{ $conv->id }})" class="flex min-w-0 flex-1 items-center gap-2 text-left">
                            <svg class="h-4 w-4 shrink-0 opacity-50" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            <span class="truncate text-sm font-medium">{{ $conv->title }}</span>
                        </button>
                        <button wire:click="deleteConversation({{ $conv->id }})" wire:confirm="Delete this conversation?" class="grid h-7 w-7 shrink-0 place-items-center rounded-lg opacity-0 text-red-400 transition group-hover:opacity-100 hover:bg-red-500/10" aria-label="Delete">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6 6 18M6 6l12 12"/></svg>
                        </button>
                    </div>
                @empty
                    <div class="px-3 py-8 text-center text-sm text-on-surface-variant/50 dark:text-inverse-on-surface/40">
                        <div class="mb-1 text-2xl">💬</div>
                        <p>No conversations yet</p>
                    </div>
                @endforelse
            </div>
        </aside>

        <!-- Messages + Composer -->
        <div class="flex flex-1 flex-col overflow-hidden rounded-2xl border border-outline-variant/30 bg-surface-container-lowest dark:border-white/10 dark:bg-midnight-850">
            <!-- Messages area -->
            <div id="chat-scroll" class="flex-1 space-y-5 overflow-y-auto px-5 py-5" x-init="scroll()">
                @if (!$configured)
                    <div class="mx-auto mt-16 max-w-sm text-center">
                        <div class="mx-auto mb-4 grid h-16 w-16 place-items-center rounded-2xl bg-amber/10">
                            <svg class="h-8 w-8 text-amber" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                        </div>
                        <h2 class="text-xl font-bold text-on-surface dark:text-inverse-on-surface">API key required</h2>
                        <p class="mt-2 text-sm text-on-surface-variant/70 dark:text-inverse-on-surface/60">Add your OpenRouter API key in Settings to start chatting. It's encrypted end-to-end.</p>
                        <a href="{{ route('settings') }}" wire:navigate class="btn-primary mt-5 inline-flex text-sm">Go to Settings</a>
                    </div>

                @elseif ($messages->count() === 0)
                    <div class="mx-auto mt-20 flex max-w-md flex-col items-center text-center">
                        <div class="mb-5 grid h-20 w-20 place-items-center rounded-3xl bg-violet/10">
                            <svg class="h-10 w-10 text-violet" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                <path d="M8 9h8M8 13h6"/>
                            </svg>
                        </div>
                        <h2 class="text-2xl font-extrabold tracking-tight text-on-surface dark:text-inverse-on-surface">Start a conversation</h2>
                        <p class="mt-2 text-sm text-on-surface-variant/70 dark:text-inverse-on-surface/60">Chat with GPT, Claude, Llama, Mistral and more. Choose a model above and ask anything.</p>
                        <div class="mt-6 flex flex-wrap justify-center gap-2">
                            <button @click="$wire.send('What can you help me with?')" class="btn-soft py-2 text-xs">What can you do?</button>
                            <button @click="$wire.send('Summarize the key principles of productivity')" class="btn-soft py-2 text-xs">Productivity tips</button>
                            <button @click="$wire.send('Help me brainstorm ideas for my project')" class="btn-soft py-2 text-xs">Brainstorm ideas</button>
                        </div>
                    </div>

                @else
                    @foreach ($messages as $message)
                        <div class="group flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                            <div class="flex max-w-[80%] gap-3 {{ $message->role === 'user' ? 'flex-row-reverse' : 'flex-row' }}">
                                <!-- Avatar -->
                                <div class="mt-1 grid h-8 w-8 shrink-0 place-items-center rounded-xl {{ $message->role === 'user' ? 'bg-violet/10 text-violet' : 'bg-gradient-to-br from-primary-container to-violet text-white' }}">
                                    @if ($message->role === 'user')
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="8" r="4"/><path d="M4 20c0-4 4-6 8-6s8 2 8 6"/></svg>
                                    @else
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
                                    @endif
                                </div>

                                <!-- Bubble -->
                                <div class="min-w-0">
                                    <div class="rounded-2xl px-4 py-3 {{ $message->role === 'user' ? 'bg-violet text-white' : 'bg-surface-container-low dark:bg-midnight-800' }}">
                                        @if ($message->role === 'user')
                                            <p class="whitespace-pre-wrap text-sm leading-relaxed" dir="auto">{{ $message->content }}</p>
                                        @else
                                            <div class="prose-chat text-sm" dir="auto" wire:ignore>{!! $this->md($message->content) !!}</div>
                                        @endif
                                    </div>
                                    <!-- Meta row -->
                                    <div class="mt-1 flex items-center gap-2 px-1 {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                                        <span class="text-[11px] text-on-surface-variant/40 dark:text-inverse-on-surface/30">{{ $message->created_at->diffForHumans() }}</span>
                                        <button x-data="{ copied: false }"
                                                @click="navigator.clipboard.writeText({{ json_encode($message->content) }}); copied = true; setTimeout(() => copied = false, 2000)"
                                                class="grid h-6 w-6 place-items-center rounded-lg text-on-surface-variant/30 opacity-0 transition group-hover:opacity-100 hover:bg-on-surface/5 dark:text-inverse-on-surface/30 dark:hover:bg-white/10"
                                                aria-label="Copy">
                                            <svg x-show="!copied" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                                            <svg x-show="copied" class="h-3.5 w-3.5 text-green-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                @endif

                <!-- Live streaming target -->
                @if ($isStreaming)
                    <div class="flex justify-start" wire:key="streaming-{{ $conversationId }}"
                         x-data="{ thinking: true }"
                         x-init="$nextTick(() => {
                             const target = $el.querySelector('.stream-content');
                             if (!target) return;
                             const obs = new MutationObserver(() => {
                                 if (target.textContent.length > 10) { thinking = false; obs.disconnect(); }
                             });
                             obs.observe(target, { childList: true, characterData: true, subtree: true });
                             setTimeout(() => { thinking = false; obs.disconnect(); }, 15000);
                         })">
                        <div class="flex max-w-[80%] gap-3">
                            <div class="mt-1 grid h-8 w-8 shrink-0 place-items-center rounded-xl bg-gradient-to-br from-primary-container to-violet text-white">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2a4 4 0 0 1 4 4c0 2-2 3-2 5h-4c0-2-2-3-2-5a4 4 0 0 1 4-4z"/><path d="M12 14v4M8 22h8"/></svg>
                            </div>
                            <div>
                                <div class="rounded-2xl bg-surface-container-low px-4 py-3 dark:bg-midnight-800">
                                    <div wire:stream="streamed">
                                        <p class="stream-content whitespace-pre-wrap text-sm leading-relaxed" dir="auto" wire:ignore></p>
                                    </div>
                                    <!-- Thinking dots (until first content arrives) -->
                                    <div x-show="thinking" class="flex items-center gap-1.5 py-1">
                                        <span class="text-sm font-medium text-on-surface-variant/60 dark:text-inverse-on-surface/50">Thinking</span>
                                        <span class="flex items-center gap-1">
                                            <span class="h-2 w-2 animate-bounce rounded-full bg-violet" style="animation-delay: 0ms"></span>
                                            <span class="h-2 w-2 animate-bounce rounded-full bg-violet" style="animation-delay: 150ms"></span>
                                            <span class="h-2 w-2 animate-bounce rounded-full bg-violet" style="animation-delay: 300ms"></span>
                                        </span>
                                    </div>
                                    <!-- Streaming cursor (once content arrives) -->
                                    <span x-show="!thinking" x-cloak class="ml-0.5 inline-block h-4 w-1.5 animate-pulse-soft bg-violet align-middle"></span>
                                </div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Composer -->
            <div class="border-t border-outline-variant/30 px-4 py-3 dark:border-white/10">
                <form wire:submit="send(null, '{{ $model }}')" class="flex items-end gap-2">
                    <div class="relative flex-1">
                        <textarea wire:model="prompt" rows="1" placeholder="Ask anything…" class="input max-h-36 w-full resize-none pr-10"
                            x-on:keydown.enter.prevent="$wire.send(null, '{{ $model }}')"
                            x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 144) + 'px'"></textarea>
                        <button type="submit" class="absolute bottom-1.5 right-1.5 grid h-8 w-8 place-items-center rounded-lg bg-violet text-white transition hover:bg-violet-light disabled:opacity-50 disabled:pointer-events-none" @disabled($isStreaming) aria-label="Send">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
