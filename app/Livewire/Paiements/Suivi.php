<?php

namespace App\Livewire\Paiements;

use App\Models\Paiement;
use App\Services\PaiementService;
use App\Support\Wave;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Illuminate\Support\Carbon;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Page de paiement d'un client : 1) payer avec le lien Wave (montant exact pré-rempli),
 * 2) envoyer le justificatif. Le statut « validé » n'est jamais posé ici (seulement par un administrateur).
 */
#[Layout('layouts.espace')]
class Suivi extends Component
{
    use WithFileUploads;

    #[Locked]
    public Paiement $paiement;

    public string $transaction_id = '';
    public ?string $montant_declare = null;
    public string $telephone = '';
    public ?string $paye_at = null;
    public $capture = null;

    /**
     * Ce qui a été lu sur la capture. Verrouillé : le navigateur ne peut pas le modifier, et les champs lus
     * sont grisés ; à l'envoi, ce sont ces valeurs qui sont enregistrées, pas celles du formulaire.
     */
    #[Locked]
    public array $lu = [];

    #[Locked]
    public string $texteLu = '';

    public function mount(Paiement $paiement): void
    {
        $u = auth()->user();
        abort_unless($u && ($paiement->user_id === $u->id || $u->estAdmin()), 404);
        $this->paiement = $paiement;
    }

    /** Nouvelle capture choisie : on oublie la lecture précédente. */
    public function debutLecture(): void
    {
        $this->lu = [];
        $this->texteLu = '';
        $this->reset(['transaction_id', 'montant_declare', 'telephone', 'paye_at']);
        $this->resetValidation();
    }

    /** Résultat de la lecture de la capture (fait dans le navigateur) : les valeurs trouvées remplissent et verrouillent les champs. */
    public function appliquerLecture(array $r): void
    {
        abort_unless($this->paiement->user_id === auth()->id() && $this->paiement->peutRecevoirJustificatif(), 403);

        $lu = [];
        $tx = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', (string) ($r['transaction_id'] ?? '')));
        if (strlen($tx) >= 6 && strlen($tx) <= 64) {
            $lu['transaction_id'] = $tx;
        }
        $tel = preg_replace('/\D/', '', (string) ($r['telephone'] ?? ''));
        if (strlen($tel) >= 8 && strlen($tel) <= 15) {
            $lu['telephone'] = $tel;
        }
        $montant = filter_var($r['montant'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10_000_000]]);
        if ($montant) {
            $lu['montant'] = $montant;
        }
        if (is_string($r['paye_at'] ?? null) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $r['paye_at'])) {
            try {
                $lu['paye_at'] = Carbon::createFromFormat('Y-m-d\TH:i', $r['paye_at'])->format('Y-m-d\TH:i');
            } catch (\Throwable) {
            }
        }

        $this->lu = $lu;
        $this->texteLu = mb_substr(trim((string) ($r['texte'] ?? '')), 0, 3000);
        $this->transaction_id = $lu['transaction_id'] ?? '';
        $this->telephone = $lu['telephone'] ?? '';
        $this->montant_declare = isset($lu['montant']) ? (string) $lu['montant'] : null;
        $this->paye_at = $lu['paye_at'] ?? null;
        $this->resetValidation();
    }

    public function estVerrouille(string $champ): bool
    {
        return array_key_exists($champ, $this->lu);
    }

    public function envoyer(PaiementService $service): void
    {
        abort_unless($this->paiement->user_id === auth()->id(), 403);

        // Les valeurs lues sur la capture priment : un champ grisé ne peut pas être changé.
        $this->transaction_id = $this->lu['transaction_id'] ?? $this->transaction_id;
        $this->telephone = $this->lu['telephone'] ?? $this->telephone;
        $this->montant_declare = isset($this->lu['montant']) ? (string) $this->lu['montant'] : $this->montant_declare;
        $this->paye_at = $this->lu['paye_at'] ?? $this->paye_at;

        $this->validate([
            'transaction_id' => ['required', 'string', 'min:6', 'max:64', 'regex:/^[A-Za-z0-9_\-\s]+$/'],
            'montant_declare' => ['required', 'integer', 'min:1'],
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'paye_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'capture' => ['required', 'image', \App\Filament\Support\ChampImage::REGLE, 'max:3072'],
        ], [
            'transaction_id.required' => 'Recopiez le numéro de transaction indiqué dans Wave.',
            'transaction_id.regex' => 'Le numéro de transaction ne contient que des lettres, des chiffres et « _ ».',
            'montant_declare.required' => 'Indiquez le montant inscrit sur le reçu.',
            'telephone.required' => 'Indiquez le numéro inscrit sur le reçu.',
            'paye_at.required' => 'Indiquez la date et l’heure du paiement inscrites sur le reçu.',
            'paye_at.date_format' => 'Date et heure invalides.',
            'capture.required' => 'Ajoutez la capture d’écran du reçu Wave.',
            'capture.image' => 'La capture doit être une image (photo ou capture d’écran).',
            'capture.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, AVIF ou BMP.',
            'capture.max' => 'L’image ne doit pas dépasser 3 Mo.',
        ]);

        $manuels = array_values(array_diff(array_keys(Paiement::CHAMPS_RECU), array_keys($this->lu)));
        $this->paiement = $service->soumettreJustificatif(
            $this->paiement, (int) $this->montant_declare, $this->transaction_id, $this->capture, $this->telephone ?: null,
            $this->paye_at ? Carbon::createFromFormat('Y-m-d\TH:i', $this->paye_at) : null,
            ['lus' => array_keys($this->lu), 'manuels' => $manuels, 'texte' => $this->texteLu ?: null],
        );
        $this->reset(['transaction_id', 'montant_declare', 'capture', 'paye_at', 'lu', 'texteLu']);
    }

    /** Paiement en ligne SasPay : on crée la page de paiement et on y envoie le client. */
    public function payerEnLigne(\App\Services\SasPay $saspay)
    {
        abort_unless($this->paiement->user_id === auth()->id() && $this->paiement->peutRecevoirJustificatif(), 403);
        try {
            return $this->redirect($saspay->creerSession($this->paiement));
        } catch (\RuntimeException $e) {
            $this->addError('enligne', $e->getMessage());
        }
    }

    /** Retour sur la page : on revérifie auprès de SasPay (le client a peut-être payé). */
    public function verifierEnLigne(\App\Services\SasPay $saspay): void
    {
        if ($this->paiement->saspay_session_id && $this->paiement->statut === \App\Enums\StatutPaiement::EnAttente) {
            $saspay->verifier($this->paiement);
        }
    }

    /** Le client renonce à cet achat (tant qu'il n'a pas envoyé de justificatif). */
    public function annuler(PaiementService $service)
    {
        $service->annulerParClient($this->paiement, auth()->user());
        session()->flash('succes', 'Achat annulé : '.$this->paiement->refresh()->libelle().'. Rien ne vous sera demandé.');

        return $this->redirectRoute('compte', navigate: true);
    }

    public function render()
    {
        $this->paiement->refresh();

        return view('livewire.paiements.suivi', [
            'lienWave' => Wave::lien($this->paiement->montant_attendu),
            'enLigne' => \App\Services\SasPay::estConfigure(),
        ])->title('Paiement '.$this->paiement->reference.' | Mondialito Sports');
    }
}
