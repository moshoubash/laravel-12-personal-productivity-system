<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LifeOsPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->user = User::first();
    }

    public function test_authenticated_pages_load(): void
    {
        $pages = ['/home', '/life', '/focus', '/discovery', '/chat', '/settings'];
        foreach ($pages as $page) {
            $response = $this->actingAs($this->user)->get($page);
            $response->assertOk();
        }
        $this->assertTrue(true);
    }
}
