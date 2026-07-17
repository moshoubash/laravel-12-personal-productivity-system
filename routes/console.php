<?php

use App\Models\User;
use App\Services\RecommendationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::call(function () {
    $service = app(RecommendationService::class);
    User::chunk(100, function ($users) use ($service) {
        foreach ($users as $user) {
            auth()->onceUsingId($user->id);
            try {
                $service->refresh();
            } catch (\Exception) {
                // per-user failure is non-fatal
            }
        }
    });
})->dailyAt('06:00')->name('discovery-daily-refresh');

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
