<?php

namespace App\Console\Commands;

use App\Enums\RoleUser;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * php artisan mondialito:admin
 * Crée (ou promeut) un compte administrateur avec un mot de passe solide.
 * À utiliser en production à la place des comptes de démonstration.
 */
class CreerAdmin extends Command
{
    protected $signature = 'mondialito:admin';

    protected $description = 'Crée ou met à jour un compte administrateur Mondialito Sports';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->ask('E-mail')));
        $nom = (string) $this->ask('Nom complet', 'Administrateur Mondialito');
        $mdp = (string) $this->secret('Mot de passe (12 caractères minimum, lettres et chiffres)');
        $confirmation = (string) $this->secret('Confirmez le mot de passe');

        $v = Validator::make(compact('email', 'nom', 'mdp'), [
            'email' => ['required', 'email'],
            'nom' => ['required', 'max:120'],
            'mdp' => ['required', 'min:12', 'regex:/[A-Za-z]/', 'regex:/\d/'],
        ]);

        if ($v->fails() || $mdp !== $confirmation) {
            $this->error($mdp !== $confirmation ? 'Les mots de passe ne correspondent pas.' : $v->errors()->first());

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->forceFill([
            'name' => $nom,
            'password' => $mdp,
            'role' => RoleUser::Admin,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->info(($user->wasRecentlyCreated ? 'Compte créé' : 'Compte mis à jour').' : '.$email.' (administrateur).');

        return self::SUCCESS;
    }
}
