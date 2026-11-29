<?php

namespace App\Livewire\Settings;

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Mon profil : photo, nom, e-mail (à reconfirmer s'il change), téléphone. */
#[Layout('layouts.espace')]
#[Title('Mon profil | Mondialito Sports')]
class Profile extends Component
{
    use ProfileValidationRules, WithFileUploads;

    public string $name = '';

    public string $email = '';

    public string $telephone = '';

    public $photo = null;

    public function mount(): void
    {
        $u = Auth::user();
        $this->name = $u->name;
        $this->email = $u->email;
        $this->telephone = (string) $u->telephone;
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo', ['photo' => ['nullable', 'image', \App\Filament\Support\ChampImage::REGLE, 'max:3072']], [
            'photo.image' => 'Choisissez une image (photo ou capture).',
            'photo.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, AVIF ou BMP.',
            'photo.max' => 'L’image ne doit pas dépasser 3 Mo.',
        ]);
    }

    public function updateProfileInformation(): void
    {
        $user = Auth::user();
        $valide = $this->validate($this->profileRules($user->id) + [
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'photo' => ['nullable', 'image', \App\Filament\Support\ChampImage::REGLE, 'max:3072'],
        ], ['telephone.regex' => 'Numéro de téléphone invalide.']);

        $user->fill(['name' => trim($valide['name']), 'email' => strtolower(trim($valide['email'])), 'telephone' => $valide['telephone'] ?: null]);
        if ($this->photo) {
            $ancienne = $user->photo;
            $user->photo = $this->photo->store('profils', 'public');
            if ($ancienne && ! str_contains($ancienne, '..')) {
                Storage::disk('public')->delete($ancienne);
            }
            $this->photo = null;
        }
        $emailChange = $user->isDirty('email');
        if ($emailChange) {
            $user->email_verified_at = null;
        }
        $user->save();
        if ($emailChange) {
            $user->sendEmailVerificationNotification();
        }

        $this->dispatch('ms-annonce', message: $emailChange ? 'Profil enregistré. Confirmez votre nouvelle adresse e-mail.' : 'Profil enregistré.');
    }

    public function retirerPhoto(): void
    {
        $user = Auth::user();
        if ($user->photo && ! str_contains($user->photo, '..')) {
            Storage::disk('public')->delete($user->photo);
        }
        $user->forceFill(['photo' => null])->save();
        $this->dispatch('ms-annonce', message: 'Photo retirée.');
    }

    public function resendVerificationNotification(): void
    {
        $user = Auth::user();
        if (! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
        $this->dispatch('ms-annonce', message: 'Un nouveau lien de confirmation vient de partir.');
    }

    #[Computed]
    public function hasUnverifiedEmail(): bool
    {
        return Auth::user() instanceof MustVerifyEmail && ! Auth::user()->hasVerifiedEmail();
    }

    #[Computed]
    public function showDeleteUser(): bool
    {
        return ! Auth::user()->estAdmin();
    }
}
