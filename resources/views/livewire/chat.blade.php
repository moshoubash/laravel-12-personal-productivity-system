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

        $history = $conversation->messages()->where('id', '!=', $userMessage->id)->get();
        $apiMessages = $history->map(fn ($m) => ['role' => $m->role, 'content' => $m->content])->push(['role' => 'user', 'content' => $text])->toArray();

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

<div class="flex h-[calc(100vh-9rem)] flex-col" x-data="{ scroll() { $nextTick(() => { const el = document.getElementById('chat-scroll'); if (el) el.scrollTop = el.scrollHeight; }) } }" @message-added.window="scroll()" @stream-done.window="scroll()">
    <!-- Header -->
    <div class="mb-3 flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <button @click="document.getElementById('chat-sidebar').classList.toggle('hidden')" class="btn-ghost h-10 w-10 !px-0 lg:hidden" aria-label="Conversations">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M3 12h18M3 18h18"/></svg>
            </button>
            <h1 class="text-xl font-extrabold">AI Chat</h1>
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="model" wire:change="switchModel($event.target.value)" class="input w-auto py-2 text-sm">
                @foreach ($models as $id => $label)
                    <option value="{{ $id }}">{{ $label }}</option>
                @endforeach
            </select>
            <button wire:click="newConversation" class="btn-soft text-sm">New</button>
        </div>
    </div>

    <div class="flex flex-1 gap-3 overflow-hidden">
        <!-- Sidebar -->
        <aside id="chat-sidebar" class="hidden w-60 shrink-0 flex-col overflow-y-auto rounded-2xl bg-black/5 p-2 dark:bg-white/5 lg:flex">
            <button wire:click="newConversation" class="btn-soft mb-2 w-full text-sm">+ New chat</button>
            <div class="space-y-1">
                @foreach ($conversations as $conv)
                    <div class="group flex items-center gap-1 rounded-xl px-3 py-2 {{ $conv->id === $conversationId ? 'bg-violet/10 text-violet' : 'hover:bg-black/5 dark:hover:bg-white/10' }}">
                        <button wire:click="selectConversation({{ $conv->id }})" class="flex-1 truncate text-left text-sm font-medium">
                            {{ $conv->title }}
                        </button>
                        <button wire:click="deleteConversation({{ $conv->id }})" wire:confirm="Delete this conversation?" class="opacity-0 transition group-hover:opacity-100" aria-label="Delete">
                            <svg class="h-4 w-4 text-red-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/></svg>
                        </button>
                    </div>
                @endforeach
            </div>
        </aside>

        <!-- Messages -->
        <div class="flex flex-1 flex-col overflow-hidden rounded-2xl bg-black/5 dark:bg-white/5">
            <div id="chat-scroll" class="flex-1 space-y-4 overflow-y-auto p-4" x-init="scroll()">
                @if (!$configured)
                    <div class="mx-auto mt-10 max-w-sm rounded-2xl bg-amber/10 p-5 text-center text-sm text-amber">
                        <div class="text-3xl">🔑</div>
                        <p class="mt-2 font-semibold">No API key yet</p>
                        <p class="mt-1 text-amber/80">Add your OpenRouter API key in Settings to start chatting. It's encrypted and only sent to OpenRouter.</p>
                        <a href="{{ route('settings') }}" wire:navigate class="btn-primary mt-3 inline-flex text-sm">Go to Settings</a>
                    </div>
                @elseif ($messages->count() === 0)
                    <div class="mx-auto mt-16 max-w-sm text-center text-midnight-900/40 dark:text-cream/40">
                        <div class="text-5xl">✨</div>
                        <p class="mt-3 font-semibold">Start a conversation</p>
                        <p class="text-sm">Chat with GPT, Claude, Llama, Mistral and more.</p>
                    </div>
                @else
                    @foreach ($messages as $message)
                        <div class="group flex {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}">
                            <div class="relative max-w-[85%] rounded-2xl px-4 py-3 {{ $message->role === 'user' ? 'bg-violet text-white' : 'bg-white dark:bg-midnight-800' }}">
                                <button x-data="{ copied: false }" @click="navigator.clipboard.writeText({{ json_encode($message->content) }}); copied = true; setTimeout(() => copied = false, 2000)" class="absolute -top-2 right-2 grid h-7 w-7 place-items-center rounded-full bg-white/20 text-xs opacity-0 shadow transition group-hover:opacity-100 hover:bg-white/30" aria-label="Copy">
                                    <svg x-show="!copied" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><rect x="8" y="2" width="8" height="4" rx="1" ry="1"/></svg>
                                    <svg x-show="copied" class="h-4 w-4 text-green-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><polyline points="20 6 9 17 4 12"/></svg>
                                </button>
                                @if ($message->role === 'user')
                                    <p class="whitespace-pre-wrap text-sm leading-relaxed" dir="auto">{{ $message->content }}</p>
                                @else
                                    <div class="prose-chat text-sm" dir="auto" wire:ignore>{!! $this->md($message->content) !!}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                @endif

                <!-- Live streaming target -->
                @if ($isStreaming)
                    <div class="flex justify-start" wire:stream="streamed">
                        <div class="max-w-[85%] rounded-2xl bg-white px-4 py-3 dark:bg-midnight-800">
                            <p class="whitespace-pre-wrap text-sm leading-relaxed" dir="auto" wire:ignore></p>
                            <span class="ml-1 inline-block h-4 w-1.5 animate-pulse-soft bg-violet align-middle"></span>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Composer -->
            <div class="border-t border-black/5 p-3 dark:border-white/10">
                <form wire:submit="send(null, '{{ $model }}')" class="flex items-end gap-2">
                    <textarea wire:model="prompt" rows="1" placeholder="Message the AI…" class="input max-h-32 flex-1 resize-none"
                        x-on:keydown.enter.prevent="$wire.send(null, '{{ $model }}')"
                        x-on:input="$el.style.height = 'auto'; $el.style.height = Math.min($el.scrollHeight, 128) + 'px'"></textarea>
                    <button type="submit" class="btn-primary h-12 w-12 shrink-0 !px-0" @disabled($isStreaming) aria-label="Send">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m22 2-7 20-4-9-9-4zM22 2 11 13"/></svg>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
