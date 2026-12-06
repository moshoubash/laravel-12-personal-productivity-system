<?php

namespace Tests\Feature;

use App\Models\PomodoroSession;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FocusPageTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first();
    }

    public function test_focus_page_renders_with_clean_studio_layout(): void
    {
        $response = $this->actingAs($this->user)->get('/focus');

        $response->assertOk()
            ->assertSee('Zen mode')
            ->assertSee('Soundscape')
            ->assertSee('Last 7 days');
    }

    public function test_starting_and_completing_focus_session_updates_stats(): void
    {
        Livewire::actingAs($this->user)
            ->test('focus')
            ->call('startSession', 'focus', 1500)
            ->assertSet('activeSessionId', fn ($id) => $id !== null)
            ->call('completeSession', 'focus', 1500)
            ->assertSet('activeSessionId', null);

        $session = PomodoroSession::where('user_id', $this->user->id)->latest('id')->first();
        $this->assertNotNull($session);
        $this->assertTrue($session->completed);
        $this->assertNotNull($session->ended_at);

        $this->assertDatabaseHas('focus_streaks', [
            'user_id' => $this->user->id,
            'focus_seconds' => 1500,
            'sessions_count' => 1,
        ]);
    }
}
