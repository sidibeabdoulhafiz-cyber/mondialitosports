<?php

use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Security;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

// Profil et sécurité : dans l'espace utilisateur (/mon-espace/…). Les anciennes adresses /settings/… y renvoient.
Route::middleware('auth')->group(function () {
    Route::livewire('mon-espace/profil', Profile::class)->name('profile.edit');

    Route::livewire('mon-espace/securite', Security::class)
        ->middleware(
            when(
                Features::canManageTwoFactorAuthentication()
                && Features::optionEnabled(Features::twoFactorAuthentication(), 'confirmPassword'),
                ['password.confirm'],
                [],
            ),
        )
        ->name('security.edit');

    Route::redirect('settings', '/mon-espace/profil');
    Route::redirect('settings/profile', '/mon-espace/profil');
    Route::redirect('settings/security', '/mon-espace/securite');
    Route::redirect('settings/appearance', '/mon-espace/profil')->name('appearance.edit');
});
