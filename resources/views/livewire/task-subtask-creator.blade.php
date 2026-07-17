<?php

use Livewire\Attributes\Layout;
use Livewire\Volt\Component;

new #[Layout('components.layouts.app-shell')] class extends Component
{
    public int $taskId;
    public string $title = '';

    public function add(): void
    {
        $this->dispatch('add-subtask', parentId: $this->taskId, title: $this->title);
        $this->title = '';
    }
}; ?>

<div>
    <form wire:submit="add" class="flex items-center gap-2">
        <input wire:model="title" type="text" placeholder="Add subtask…" class="input py-2 text-sm" maxlength="255" autocomplete="off">
        <button type="submit" class="btn-soft h-9 shrink-0 !px-3 py-2" aria-label="Add subtask">Add</button>
    </form>
</div>
