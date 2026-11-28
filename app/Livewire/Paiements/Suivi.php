<?php

namespace App\Livewire\Paiements;

use App\Models\Paiement;
use App\Services\PaiementService;
use App\Support\Wave;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Page de paiement d'un client : 1) payer avec le lien Wave (montant exact pré-rempli),
 * 2) envoyer le justificatif. Le statut « validé » n'est jamais posé ici (seulement par un administrateur).
 */
#[Layout('layouts.public')]
class Suivi extends Component
{
    use WithFileUploads;

    public Paiement $paiement;

    public string $transaction_id = '';
    public ?string $montant_declare = null;
    public string $telephone = '';
    public $capture = null;

    public function mount(Paiement $paiement): void
    {
        $u = auth()->user();
        abort_unless($u && ($paiement->user_id === $u->id || $u->estAdmin()), 404);
        $this->paiement = $paiement;
        $this->telephone = (string) $u->telephone;
    }

    public function envoyer(PaiementService $service): void
    {
        abort_unless($this->paiement->user_id === auth()->id(), 403);

        $this->validate([
            'transaction_id' => ['required', 'string', 'min:6', 'max:64', 'regex:/^[A-Za-z0-9_\-\s]+$/'],
            'montant_declare' => ['required', 'integer', 'min:1'],
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'capture' => ['required', 'image', \App\Filament\Support\ChampImage::REGLE, 'max:3072'],
        ], [
            'transaction_id.required' => 'Recopiez le numéro de transaction indiqué dans Wave.',
            'transaction_id.regex' => 'Le numéro de transaction ne contient que des lettres, des chiffres et « _ ».',
            'montant_declare.required' => 'Indiquez le montant inscrit sur le reçu.',
            'capture.required' => 'Ajoutez la capture d’écran du reçu Wave.',
            'capture.image' => 'La capture doit être une image (photo ou capture d’écran).',
            'capture.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, AVIF ou BMP.',
            'capture.max' => 'L’image ne doit pas dépasser 3 Mo.',
        ]);

        $this->paiement = $service->soumettreJustificatif(
            $this->paiement, (int) $this->montant_declare, $this->transaction_id, $this->capture, $this->telephone ?: null,
        );
        $this->reset(['transaction_id', 'montant_declare', 'capture']);
    }

    public function render()
    {
        $this->paiement->refresh();

        return view('livewire.paiements.suivi', [
            'lienWave' => Wave::lien($this->paiement->montant_attendu),
        ])->title('Paiement '.$this->paiement->reference.' | Mondialito Sports');
    }
}
