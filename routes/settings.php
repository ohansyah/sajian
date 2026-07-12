<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'onboarding'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')->name('profile.edit');
    Route::livewire('settings/whatsapp', 'pages::settings.whatsapp')->name('whatsapp.edit');
    Route::livewire('settings/store-setup', 'pages::settings.store-setup')->name('store-setup.edit');
});

Route::middleware(['auth', 'verified', 'onboarding'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
