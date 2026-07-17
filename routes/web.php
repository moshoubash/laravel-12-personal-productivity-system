<?php

use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Route::middleware(['auth', 'verified'])->group(function () {
    Volt::route('/home', 'home')->name('home');
    Volt::route('/life', 'life')->name('life');
    Volt::route('/focus', 'focus')->name('focus');
    Volt::route('/discovery', 'discovery')->name('discovery');
    Volt::route('/chat', 'chat')->name('chat');
    Volt::route('/settings', 'settings')->name('settings');
});

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__.'/auth.php';
