<?php

namespace App\Livewire\Tournoi;

use App\Enums\StatutEquipe;
use App\Filament\Support\ChampImage;
use App\Models\Equipe;
use App\Models\Tournoi;
use App\Models\Ville;
use App\Services\Carrieres;
use App\Services\PaiementService;
use App\Support\UneSeuleFois;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/** Inscription d'une équipe par son président, dans son espace (back-office), avec paiement Wave si le tournoi est payant. */
#[Layout('layouts.espace')]
class Inscription extends Component
{
    use WithFileUploads;

    public Tournoi $tournoi;

    public string $nom = '';

    public ?int $ville_id = null;

    public string $telephone = '';

    public $logo = null;

    public bool $reglement = false;

    /** Suite d'une équipe déjà inscrite par ce président (même club) : son historique la suit. */
    public ?int $club_id = null;

    public function mount(Tournoi $tournoi): void
    {
        $this->tournoi = $tournoi;
        $this->telephone = (string) auth()->user()->telephone;
        $this->ville_id = $tournoi->ville_id;
        $clubs = app(Carrieres::class)->clubsDe(auth()->user());
        if ($clubs->count() === 1) {
            $this->club_id = $clubs->first()->id;
            $this->nom = $clubs->first()->nom;
        }
    }

    public function placesRestantes(): int
    {
        return max(0, (int) $this->tournoi->max_equipe - $this->tournoi->equipes()->where('statut', 'approuve')->count());
    }

    public function inscrire(PaiementService $paiements): void
    {
        // Seuls les présidents validés par l'administration (et les administrateurs) inscrivent une équipe
        abort_unless(auth()->user()->can('gerer-des-equipes'), 403);
        abort_unless($this->tournoi->statut?->value === 'ouvert' && $this->placesRestantes() > 0, 403);
        abort_if($this->monEquipe() !== null, 403);

        $this->validate([
            'nom' => ['required', 'string', 'min:2', 'max:60', Rule::unique('equipes', 'nom')->where('tournoi_id', $this->tournoi->id)],
            'ville_id' => ['nullable', 'exists:villes,id'],
            'telephone' => ['required', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'logo' => ['nullable', 'image', ChampImage::REGLE, 'max:3072'],
            'reglement' => ['accepted'],
            'club_id' => ['nullable', Rule::exists('clubs', 'id')->where('president_id', auth()->id())],
        ], [
            'nom.unique' => 'Une équipe porte déjà ce nom dans ce tournoi.',
            'telephone.required' => 'Indiquez un numéro pour que l’organisation puisse vous joindre.',
            'telephone.regex' => 'Numéro de téléphone invalide.',
            'reglement.accepted' => 'Vous devez accepter le règlement du tournoi.',
            'logo.mimes' => 'Formats acceptés : JPG, PNG, WebP, GIF, AVIF ou BMP.',
            'logo.max' => 'Le logo ne doit pas dépasser 3 Mo.',
        ]);

        // Double clic ou deux onglets : une seule inscription à la fois par président et par tournoi
        if (! UneSeuleFois::executer('inscription:'.$this->tournoi->id.':'.auth()->id(), fn () => $this->enregistrer($paiements))) {
            $this->addError('nom', 'Votre inscription est déjà en cours d’envoi.');
        }
    }

    private function enregistrer(PaiementService $paiements): void
    {
        abort_if($this->monEquipe() !== null, 403);   // vérifié à nouveau sous verrou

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

        if ($this->club_id) {
            app(Carrieres::class)->rattacherClub($equipe, $this->club_id);
        }
        $user->forceFill(['telephone' => $this->telephone])->save();

        $montant = (int) round((float) $this->tournoi->montant_inscription);
        if ($montant > 0) {
            $paiement = $paiements->demander($equipe, 'inscription', $montant, $user);

            $this->redirectRoute('paiements.suivi', $paiement, navigate: true);

            return;
        }

        session()->flash('succes', 'Inscription envoyée : l’organisation va la valider.');
        $this->redirectRoute('compte.equipes', navigate: true);
    }

    private function monEquipe(): ?Equipe
    {
        return Equipe::where('tournoi_id', $this->tournoi->id)->where('president_id', auth()->id())->first();
    }

    public function render()
    {
        return view('livewire.tournoi.inscription', [
            'monEquipe' => $this->monEquipe()?->load('paiements'),
            'villes' => Ville::options(),
            'clubs' => app(Carrieres::class)->clubsDe(auth()->user()),
            'places' => $this->placesRestantes(),
            'montant' => (int) round((float) $this->tournoi->montant_inscription),
        ])->title('Inscrire une équipe | '.$this->tournoi->nom);
    }
}
