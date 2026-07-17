<?php

use App\Models\UserSetting;
use App\Services\OpenRouterService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public ?string $openrouter_api_key = '';
    public string $default_model = 'openai/gpt-4o-mini';
    public bool $reveal = false;

    public function mount(): void
    {
        $setting = Auth::user()->setting;
        if ($setting) {
            $this->openrouter_api_key = '';
            $this->default_model = $setting->default_model ?? 'openai/gpt-4o-mini';
        }
    }

    public function save(): void
    {
        $this->validate([
            'openrouter_api_key' => 'nullable|string|max:200',
            'default_model' => 'required|string|max:120',
        ]);

        $setting = Auth::user()->setting()->firstOrNew();
        $setting->default_model = $this->default_model;

        if (trim($this->openrouter_api_key) !== '' && trim($this->openrouter_api_key) !== '••••••••••••') {
            $setting->openrouter_api_key = trim($this->openrouter_api_key);
        }
        $setting->save();

        $this->openrouter_api_key = '';
        $this->reveal = false;
        session()->flash('status', 'Settings saved. Your API key is encrypted and only sent to OpenRouter.');
    }

    public function removeKey(): void
    {
        $setting = Auth::user()->setting;
        if ($setting) {
            $setting->update(['openrouter_api_key' => null]);
        }
        session()->flash('status', 'API key removed.');
    }

    public function models(): array
    {
        return OpenRouterService::MODELS;
    }

    public function with(): array
    {
        return [
            'models' => $this->models(),
            'hasKey' => (bool) (Auth::user()->setting?->openrouter_api_key),
        ];
    }
}; ?>

<div>
    <header class="mb-5">
        <h1 class="text-3xl font-extrabold tracking-tight">Settings</h1>
        <p class="text-midnight-900/50 dark:text-cream/50">Manage your AI connection and preferences.</p>
    </header>

    @if (session('status'))
        <div class="mb-4 rounded-xl bg-teal/10 px-4 py-3 text-sm font-medium text-teal">{!! session('status') !!}</div>
    @endif

    <div class="card mb-5 p-5">
        <div class="mb-1 flex items-center gap-2">
            <h2 class="text-lg font-bold">OpenRouter API key</h2>
            <span class="chip bg-teal/10 text-teal">Encrypted</span>
        </div>
        <p class="mb-4 text-sm text-midnight-900/60 dark:text-cream/60">
            Your key is stored encrypted in the database and is <strong>only ever sent to OpenRouter</strong> — never exposed to the browser or any other service.
            Get a key at <a href="https://openrouter.ai/keys" target="_blank" rel="noopener" class="text-violet underline">openrouter.ai/keys</a>.
        </p>

        @if ($hasKey && !$reveal)
            <div class="mb-3 flex items-center gap-2 rounded-xl bg-black/5 px-4 py-3 dark:bg-white/5">
                <span class="font-mono text-sm">••••••••••••••••</span>
                <span class="chip bg-teal/10 text-teal">Active</span>
                <button wire:click="reveal = true" class="btn-ghost ml-auto py-1.5 text-sm">Edit</button>
                <button wire:click="removeKey" wire:confirm="Remove your API key?" class="btn-ghost py-1.5 text-sm text-red-500">Remove</button>
            </div>
        @else
            <form wire:submit="save" class="space-y-3">
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-midnight-700 dark:text-cream/70">API key</label>
                    <input wire:model="openrouter_api_key" type="password" autocomplete="off" placeholder="sk-or-..." class="input font-mono text-sm">
                    @if ($hasKey)<p class="mt-1 text-xs text-midnight-900/40 dark:text-cream/40">Leave blank to keep your existing key.</p>@endif
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-medium text-midnight-700 dark:text-cream/70">Default model</label>
                    <select wire:model="default_model" class="input">
                        @foreach ($models as $id => $label)
                            <option value="{{ $id }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="btn-primary w-full sm:w-auto">Save settings</button>
            </form>
        @endif
    </div>

    <div class="card p-5">
        <h2 class="mb-1 text-lg font-bold">Account</h2>
        <p class="mb-3 text-sm text-midnight-900/60 dark:text-cream/60">Signed in as <span class="font-semibold">{{ Auth::user()->email }}</span></p>
        <a href="{{ route('profile') }}" wire:navigate class="btn-ghost">Manage profile & password</a>
    </div>
</div>
