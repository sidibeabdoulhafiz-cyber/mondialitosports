<?php
namespace App\Models;

use App\Enums\RoleUser;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'telephone', 'photo', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => RoleUser::class,
        ];
    }

    // ── Relations ──────────────────────────────────────────────────────

    // Un président gère une seule équipe
    public function equipe(): HasOne
    {
        return $this->hasOne(Equipe::class, 'president_id');
    }

    // Un user peut écrire plusieurs actualités
    public function actualites(): HasMany
    {
        return $this->hasMany(Actualite::class);
    }

    // Un user peut acheter plusieurs tickets
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    // ── Vérifications de rôle ──────────────────────────────────────────

    public function estAdmin(): bool
    {
        return $this->role === RoleUser::Admin;
    }

    public function estPresident(): bool
    {
        return $this->role === RoleUser::President;
    }

    public function estSpectateur(): bool
    {
        return $this->role === RoleUser::Spectateur;
    }

    // ── Utilitaires ────────────────────────────────────────────────────

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn($word) => Str::substr($word, 0, 1))
            ->implode('');
    }
}