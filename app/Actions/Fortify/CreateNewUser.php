<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    /**
     * Validate and create a newly registered user.
     *
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $input['email'] = strtolower(trim((string) ($input['email'] ?? '')));

        // Contre la création de comptes en masse par un robot : 5 inscriptions par heure et par adresse IP.
        $cle = 'inscription:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($cle, 5)) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'email' => 'Trop d’inscriptions depuis cette connexion. Réessayez dans une heure.',
            ]);
        }
        \Illuminate\Support\Facades\RateLimiter::hit($cle, 3600);

        Validator::make($input, [
            ...$this->profileRules(),
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'password' => $this->passwordRules(),
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide.',
        ])->validate();

        // Le rôle n'est jamais pris dans le formulaire : tout nouveau compte est « spectateur ».
        // La case « Je suis président d'une équipe » ne fait que déposer une demande : l'administration l'accepte ou la refuse.
        $user = User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'telephone' => $input['telephone'] ?? null,
            'password' => $input['password'],
        ]);
        if (filter_var($input['je_suis_president'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $user->forceFill(['demande_president' => true])->save();
        }

        return $user;
    }
}
