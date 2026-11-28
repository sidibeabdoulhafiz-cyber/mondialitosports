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

        Validator::make($input, [
            ...$this->profileRules(),
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'password' => $this->passwordRules(),
        ], [
            'telephone.regex' => 'Numéro de téléphone invalide.',
        ])->validate();

        // Le rôle n'est jamais pris dans le formulaire : tout nouveau compte est « spectateur ».
        return User::create([
            'name' => $input['name'],
            'email' => $input['email'],
            'telephone' => $input['telephone'] ?? null,
            'password' => $input['password'],
        ]);
    }
}
