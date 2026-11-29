<?php

namespace App\Livewire\Settings;

use App\Concerns\PasswordValidationRules;
use App\Livewire\Actions\Logout;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class DeleteUserForm extends Component
{
    use PasswordValidationRules;

    public string $password = '';

    /**
     * Delete the currently authenticated user.
     */
    public function deleteUser(Logout $logout): void
    {
        $this->validate([
            'password' => $this->currentPasswordRules(),
        ]);

        $user = Auth::user();
        abort_if($user->estAdmin(), 403);
        if (\App\Models\Paiement::where('user_id', $user->id)->where('statut', \App\Enums\StatutPaiement::EnVerification)->exists()) {
            $this->addError('password', 'Un de vos paiements est en cours de vérification : attendez la réponse avant de supprimer le compte.');

            return;
        }

        tap(Auth::user(), $logout(...))->delete();

        $this->redirect('/', navigate: true);
    }
}
