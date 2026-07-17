<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Habit;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LifeOsInteractionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first();
    }

    public function test_can_add_and_toggle_task(): void
    {
        $area = $this->user->lifeAreas()->first();

        Livewire::actingAs($this->user)
            ->test('home')
            ->set('newTask', 'Write the report')
            ->set('newTaskArea', $area->id)
            ->call('addTask');

        $this->assertDatabaseHas('tasks', ['title' => 'Write the report', 'user_id' => $this->user->id]);

        $task = Task::where('title', 'Write the report')->first();
        Livewire::actingAs($this->user)->test('home')->call('toggleTask', $task->id);
        $this->assertTrue($task->fresh()->is_done);
    }

    public function test_can_create_goal_with_milestones(): void
    {
        Livewire::actingAs($this->user)
            ->test('life')
            ->set('newGoal', 'Run a marathon')
            ->set('milestonesInput', ['Train 5k', 'Train 10k'])
            ->call('addGoal');

        $this->assertDatabaseHas('goals', ['title' => 'Run a marathon']);
        $this->assertSame(2, $this->user->goals()->first()->milestones()->count());
    }

    public function test_habit_toggle_creates_log(): void
    {
        $habit = Habit::create(['user_id' => $this->user->id, 'name' => 'Test', 'color' => '#14b8a6', 'icon' => 'check']);
        Livewire::actingAs($this->user)->test('home')->call('toggleHabit', $habit->id);
        $this->assertDatabaseHas('habit_logs', ['habit_id' => $habit->id]);
    }

    public function test_chat_without_key_dispatches_notice(): void
    {
        Livewire::actingAs($this->user)
            ->test('chat')
            ->call('send', 'Hello there')
            ->assertDispatched('shownotice');

        $this->assertDatabaseMissing('conversations', ['user_id' => $this->user->id]);
    }

    public function test_chat_starts_conversation_when_configured(): void
    {
        $this->user->setting()->create(['openrouter_api_key' => 'sk-test-encrypted', 'default_model' => 'openai/gpt-4o-mini']);

        $sse = "data: {\"choices\":[{\"delta\":{\"content\":\"Hi\"}}]}\n\ndata: [DONE]\n";
        \Illuminate\Support\Facades\Http::fake([
            'openrouter.ai/api/v1/chat/completions' => \Illuminate\Support\Facades\Http::response($sse, 200),
        ]);

        Livewire::actingAs($this->user)
            ->test('chat')
            ->call('send', 'Hello');

        $this->assertDatabaseHas('conversations', ['user_id' => $this->user->id]);
        $this->assertDatabaseHas('messages', ['role' => 'assistant', 'content' => 'Hi']);
    }

    public function test_reorder_updates_sort_order(): void
    {
        $a = $this->user->tasks()->create(['title' => 'A', 'sort_order' => 0]);
        $b = $this->user->tasks()->create(['title' => 'B', 'sort_order' => 1]);

        Livewire::actingAs($this->user)
            ->test('home')
            ->call('reorderTasks', [$b->id, $a->id]);

        $this->assertEquals(0, $b->fresh()->sort_order);
        $this->assertEquals(1, $a->fresh()->sort_order);
    }
}
