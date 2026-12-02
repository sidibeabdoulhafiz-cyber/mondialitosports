<?php

namespace App\Models;

use App\Enums\RoleUser;
use App\Services\CodeVerificationService;
use App\Support\Avatar;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

#[Fillable(['name', 'email', 'telephone', 'photo', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'email_code'])]
class User extends Authenticatable implements FilamentUser, HasAvatar, HasName, MustVerifyEmail
{
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => RoleUser::class,
            'demande_president' => 'boolean',
            'email_code_expire_at' => 'datetime',
            'email_code_envoye_at' => 'datetime',
            'alertes_vues_at' => 'datetime',
            'supprime_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    // ── Relations ──────────────────────────────────────────────────────

    // Un président gère une seule équipe
    public function equipe(): HasOne
    {
        return $this->hasOne(Equipe::class, 'president_id');
    }

    /** Toutes les équipes inscrites par ce président (une par tournoi). */
    public function equipesPresidees()
    {
        return $this->hasMany(Equipe::class, 'president_id');
    }

    // Un user peut écrire plusieurs actualités
    public function actualites(): HasMany
    {
        return $this->hasMany(Actualite::class);
    }

    // Billets achetés (à travers les commandes)
    public function tickets(): HasManyThrough
    {
        return $this->hasManyThrough(Ticket::class, CommandeBillet::class);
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

    /** Agent de contrôle à l'entrée (scan des billets). Les administrateurs le sont aussi. */
    public function estGestionnaire(): bool
    {
        return $this->role === RoleUser::Gestionnaire;
    }

    public function peutControler(): bool
    {
        return $this->estAdmin() || $this->role === RoleUser::Controleur;
    }

    /** Confirmation de l'adresse : un code à 6 chiffres par e-mail (plus de lien à cliquer). */
    public function sendEmailVerificationNotification(): void
    {
        app(CodeVerificationService::class)->envoyer($this);
    }

    /** Peut inscrire une équipe, gérer un effectif et acheter des licences : présidents validés et administrateurs. */
    public function peutGererEquipe(): bool
    {
        return $this->estAdmin() || $this->estPresident();
    }

    /** Le compte a demandé à être président d'équipe et attend la réponse de l'administration. */
    public function demandePresidenceEnCours(): bool
    {
        return (bool) $this->demande_president && ! $this->peutGererEquipe();
    }

    /** Libellé du rôle affiché dans l'espace. */
    public function libelleRole(): string
    {
        return $this->demandePresidenceEnCours() ? 'Spectateur · demande de présidence en cours' : ($this->role?->label() ?? 'Spectateur');
    }

    /** Spectateur : le rôle par défaut de tout nouveau compte (rôle vide compris). */
    public function estSpectateur(): bool
    {
        return $this->role === null || $this->role === RoleUser::Spectateur;
    }

    // ── Utilitaires ────────────────────────────────────────────────────

    public function initials(): string
    {
        return Str::of($this->name)
            ->explode(' ')
            ->take(2)
            ->map(fn ($word) => Str::substr($word, 0, 1))
            ->implode('');
    }

    /** Back-office Filament : administrateurs uniquement. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->estAdmin();
    }

    /** Avatar du back-office : initiales générées sur place (aucun service externe). */
    public function commandesBillets(): HasMany
    {
        return $this->hasMany(CommandeBillet::class);
    }

    public function commandesLicences(): HasMany
    {
        return $this->hasMany(CommandeLicence::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function participationsVotes(): HasMany
    {
        return $this->hasMany(VoteParticipation::class);
    }

    public function abonnementsPush(): HasMany
    {
        return $this->hasMany(AbonnementPush::class);
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->photo ? asset('storage/'.$this->photo) : Avatar::url($this->name);
    }

    public function getFilamentName(): string
    {
        return (string) $this->name;
    }
}
