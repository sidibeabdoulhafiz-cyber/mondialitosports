<?php

namespace App\Livewire\Tournoi;

use App\Enums\RoleUser;
use App\Enums\StatutEquipe;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\Ville;
use App\Services\PaiementService;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Inscription d'une équipe en ligne par son président (compte vérifié), avec paiement Wave si le tournoi est payant. */
#[Layout('layouts.tournoi')]
class Inscription extends Component
{
    use WithFileUploads;

    public Tournoi $tournoi;

    public string $nom = '';
    public ?int $ville_id = null;
    public string $telephone = '';
    public $logo = null;
    public bool $reglement = false;

    public function mount(Tournoi $tournoi): void
    {
        $this->tournoi = $tournoi;
        $this->telephone = (string) auth()->user()->telephone;
        $this->ville_id = $tournoi->ville_id;
    }

    public function placesRestantes(): int
    {
        return max(0, (int) $this->tournoi->max_equipe - $this->tournoi->equipes()->where('statut', 'approuve')->count());
    }

    public function inscrire(PaiementService $paiements)
    {
        abort_unless($this->tournoi->statut?->value === 'ouvert' && $this->placesRestantes() > 0, 403);
        abort_if($this->monEquipe() !== null, 403);

        $this->validate([
            'nom' => ['required', 'string', 'min:2', 'max:60', Rule::unique('equipes', 'nom')->where('tournoi_id', $this->tournoi->id)],
            'ville_id' => ['nullable', 'exists:villes,id'],
            'telephone' => ['required', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'logo' => ['nullable', 'image', \App\Filament\Support\ChampImage::REGLE, 'max:3072'],
            'reglement' => ['accepted'],
        ], [
            'nom.unique' => 'Une équipe porte déjà ce nom dans ce tournoi.',
            'telephone.required' => 'Indiquez un numéro pour que l’organisation puisse vous joindre.',
            'telephone.regex' => 'Numéro de téléphone invalide.',
            'reglement.accepted' => 'Vous devez accepter le règlement du tournoi.',
            'logo.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, AVIF ou BMP.',
            'logo.max' => 'Le logo ne doit pas dépasser 3 Mo.',
        ]);

        $user = auth()->user();
        $equipe = new Equipe;
        $equipe->forceFill([
            'tournoi_id' => $this->tournoi->id,
            'ville_id' => $this->ville_id,
            'president_id' => $user->id,
            'nom' => trim($this->nom),
            'logo' => $this->logo?->store('logos/equipes', 'public'),
            'statut' => StatutEquipe::EnAttente,
        ])->save();

        $maj = ['telephone' => $this->telephone];
        if (! $user->estAdmin() && ! $user->estPresident()) {
            $maj['role'] = RoleUser::President;    // le compte devient « président d'équipe »
        }
        $user->forceFill($maj)->save();

        $montant = (int) round((float) $this->tournoi->montant_inscription);
        if ($montant > 0) {
            $paiement = $paiements->demander($equipe, 'inscription', $montant, $user);

            return $this->redirectRoute('paiements.suivi', $paiement, navigate: true);
        }

        session()->flash('succes', 'Inscription envoyée : l’organisation va la valider.');

        return $this->redirectRoute('compte', navigate: true);
    }

    private function monEquipe(): ?Equipe
    {
        return Equipe::where('tournoi_id', $this->tournoi->id)->where('president_id', auth()->id())->first();
    }

    public function render()
    {
        return view('livewire.tournoi.inscription', [
            'monEquipe' => $this->monEquipe()?->load('paiements'),
            'villes' => Ville::orderBy('nom')->get(['id', 'nom']),
            'places' => $this->placesRestantes(),
            'montant' => (int) round((float) $this->tournoi->montant_inscription),
        ])->title('Inscrire une équipe | '.$this->tournoi->nom)->layoutData(['tournoi' => $this->tournoi]);
    }
}
