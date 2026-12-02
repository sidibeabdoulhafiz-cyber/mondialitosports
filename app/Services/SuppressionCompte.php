<?php

namespace App\Services;

use App\Enums\RoleUser;
use App\Models\Actualite;
use App\Models\CommandeBillet;
use App\Models\CommandeLicence;
use App\Models\Equipe;
use App\Models\Paiement;
use App\Models\User;
use App\Models\VoteParticipation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Suppression d'un compte par l'administration.
 *  - Compte sans historique : supprimé définitivement.
 *  - Compte avec achats, paiements, votes, équipes ou articles : ces traces doivent rester (comptabilité, résultats
 *    des votes, historique des tournois). Le compte est donc ANONYMISÉ : nom, e-mail, téléphone, photo, mot de passe,
 *    double authentification et alertes effacés, plus aucune connexion possible. Ses données personnelles disparaissent.
 * Jamais son propre compte, jamais le dernier administrateur.
 */
class SuppressionCompte
{
    /** Ce qui empêche une suppression définitive : [libellé => nombre]. */
    public function historique(User $u): array
    {
        return array_filter([
            'commande(s) de billets' => CommandeBillet::where('user_id', $u->id)->count(),
            'commande(s) de licences' => CommandeLicence::where('user_id', $u->id)->count(),
            'paiement(s)' => Paiement::where('user_id', $u->id)->count(),
            'vote(s)' => VoteParticipation::where('user_id', $u->id)->count(),
            'équipe(s) présidée(s)' => Equipe::where('president_id', $u->id)->count(),
            'article(s) publié(s)' => Actualite::where('user_id', $u->id)->count(),
        ]);
    }

    public function verifier(User $u, User $par): void
    {
        if ($u->is($par)) {
            throw ValidationException::withMessages(['compte' => 'Vous ne pouvez pas supprimer votre propre compte.']);
        }
        if ($u->estAdmin() && User::where('role', RoleUser::Admin)->whereNull('supprime_at')->count() <= 1) {
            throw ValidationException::withMessages(['compte' => 'Il faut garder au moins un administrateur.']);
        }
    }

    /** @return string « supprime » ou « anonymise » */
    public function supprimer(User $u, User $par): string
    {
        $this->verifier($u, $par);
        $id = $u->id;

        return DB::transaction(function () use ($u, $par, $id) {
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $id)->delete();
            }
            $u->abonnementsPush()->delete();

            if (! $this->historique($u)) {
                $u->delete();
                Log::info('Compte supprimé par l’administration', ['compte' => $id, 'par' => $par->id]);

                return 'supprime';
            }

            $photo = $u->photo;
            $u->forceFill([
                'name' => 'Compte supprimé n° '.$id,
                'email' => 'supprime-'.$id.'-'.Str::lower(Str::random(6)).'@compte-supprime.invalid',
                'telephone' => null, 'photo' => null,
                'password' => Hash::make(Str::random(64)), 'remember_token' => null,
                'two_factor_secret' => null, 'two_factor_recovery_codes' => null, 'two_factor_confirmed_at' => null,
                'email_verified_at' => null, 'email_code' => null, 'email_code_expire_at' => null,
                'role' => RoleUser::Spectateur, 'demande_president' => false, 'supprime_at' => now(),
            ])->save();
            if ($photo && ! str_starts_with($photo, 'http')) {
                Storage::disk('public')->delete($photo);
            }
            Log::info('Compte anonymisé par l’administration', ['compte' => $id, 'par' => $par->id]);

            return 'anonymise';
        });
    }
}
