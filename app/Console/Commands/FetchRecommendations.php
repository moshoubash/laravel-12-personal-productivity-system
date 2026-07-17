<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Console\Command;

class FetchRecommendations extends Command
{
    protected $signature = 'discovery:refresh {--user= : Refresh for a specific user ID}';

    protected $description = 'Fetch fresh daily recommendations from free APIs for all (or a specific) user';

    public function handle(RecommendationService $service): int
    {
        $userId = $this->option('user');

        if ($userId) {
            $user = User::find($userId);
            if (!$user) {
                $this->error("User {$userId} not found.");
                return self::FAILURE;
            }
            auth()->onceUsingId($userId);
            $count = $service->refresh();
            $this->info("Refreshed {$count} recommendations for user {$userId}.");
            return self::SUCCESS;
        }

        User::chunk(100, function ($users) use ($service) {
            foreach ($users as $user) {
                auth()->onceUsingId($user->id);
                try {
                    $count = $service->refresh();
                    $this->line("User {$user->id}: {$count} recommendations.");
                } catch (\Exception $e) {
                    $this->warn("User {$user->id} failed: {$e->getMessage()}");
                }
            }
        });

        $this->newLine();
        $this->info('Done.');
        return self::SUCCESS;
    }
}
