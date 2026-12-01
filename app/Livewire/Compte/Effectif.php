<?php

namespace App\Livewire\Compte;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Poste;
use App\Services\EffectifService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Effectif d'une équipe, géré par son président (ou un administrateur) :
 * liste des joueurs et de leurs licences, ajout, correction, demande de retrait (accord de l'administration).
 */
#[Layout('layouts.espace')]
class Effectif extends Component
{
    use Concerns\AccesEquipe;
    use WithFileUploads;

    public Equipe $equipe;

    /** Joueur en cours de correction (null = ajout). */
    public ?int $edition = null;

    public bool $formulaire = false;

    public string $prenom = '';
    public string $nom = '';
    public ?int $poste_id = null;
    public ?string $dorsard = null;
    public ?string $date_naissance = null;

    /** Photo envoyée par le président (facultative), photo actuelle, demande de retrait de la photo. */
    public $photo = null;
    public ?string $photoActuelle = null;
    public bool $sansPhoto = false;

    /** Demande de retrait : joueur visé et motif. */
    public ?int $retrait = null;
    public string $motif = '';

    public function mount(Equipe $equipe, EffectifService $service): void
    {
        $this->equipe = $equipe;
        $this->garde();
    }

    private function service(): EffectifService
    {
        return app(EffectifService::class);
    }

    private function joueur(int $id): Joueur
    {
        return Joueur::where('equipe_id', $this->equipe->id)->findOrFail($id);
    }

    public function nouveau(): void
    {
        if (! $this->garde()) {
            return;
        }
        $this->reset(['edition', 'prenom', 'nom', 'poste_id', 'dorsard', 'date_naissance', 'photo', 'photoActuelle', 'sansPhoto']);
        $this->resetValidation();
        $this->formulaire = true;
    }

    public function modifier(int $id): void
    {
        if (! $this->garde()) {
            return;
        }
        $j = $this->joueur($id);
        $this->edition = $j->id;
        $this->prenom = (string) $j->prenom;
        $this->nom = (string) $j->nom;
        $this->poste_id = $j->poste_id;
        $this->dorsard = $j->dorsard !== null ? (string) $j->dorsard : null;
        $this->date_naissance = $j->date_naissance?->toDateString();
        $this->photo = null;
        $this->photoActuelle = $j->photo;
        $this->sansPhoto = false;
        $this->resetValidation();
        $this->formulaire = true;
    }

    public function fermer(): void
    {
        $this->formulaire = false;
        $this->retrait = null;
        $this->motif = '';
        $this->resetValidation();
    }

    public function enregistrer(): void
    {
        if (! $this->garde()) {
            return;
        }
        $d = $this->validate([
            'prenom' => ['required', 'string', 'min:2', 'max:80'],
            'nom' => ['required', 'string', 'min:2', 'max:80'],
            'poste_id' => ['nullable', 'exists:postes,id'],
            'dorsard' => ['nullable', 'integer', 'min:0', 'max:99'],
            'date_naissance' => ['nullable', 'date', 'before:today'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=120,min_height=120'],
        ], [
            'photo.image' => 'Choisissez une photo (JPG, PNG ou WebP).',
            'photo.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'photo.max' => 'La photo ne doit pas dépasser 5 Mo.',
            'photo.dimensions' => 'Photo trop petite : 120 × 120 pixels au minimum.',
            'prenom.required' => 'Indiquez le prénom du joueur.',
            'nom.required' => 'Indiquez le nom du joueur.',
            'dorsard.max' => 'Numéro de maillot entre 0 et 99.',
            'date_naissance.before' => 'La date de naissance doit être passée.',
        ]);

        unset($d['photo']);
        if ($this->photo) {
            $d['photo'] = $this->service()->enregistrerPhoto($this->photo);
        } elseif ($this->sansPhoto) {
            $d['photo'] = null;
        }

        $u = auth()->user();
        try {
            if ($this->edition) {
                $this->service()->corriger($u, $this->joueur($this->edition), $d);
                $message = 'Joueur corrigé.';
            } else {
                $this->service()->ajouter($u, $this->equipe, $d);
                $message = trim($d['prenom'].' '.$d['nom']).' est ajouté à l’effectif.';
            }
        } catch (ValidationException $e) {
            if (filled($d['photo'] ?? null)) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($d['photo']);   // pas de fichier orphelin
            }
            throw $e;
        }
        $this->fermer();
        session()->flash('succes', $message);
    }

    public function demanderRetrait(int $id): void
    {
        if (! $this->garde()) {
            return;
        }
        $this->joueur($id);
        $this->retrait = $id;
        $this->motif = '';
        $this->formulaire = false;
        $this->resetValidation();
    }

    public function envoyerRetrait(): void
    {
        if (! $this->garde()) {
            return;
        }
        abort_unless($this->retrait, 422);
        $this->service()->demanderRetrait(auth()->user(), $this->joueur($this->retrait), $this->motif);
        $this->fermer();
        session()->flash('succes', 'Demande de retrait envoyée : Mondialito Sports vous répondra.');
    }

    public function annulerRetrait(int $id): void
    {
        if (! $this->garde()) {
            return;
        }
        $this->service()->annulerDemande(auth()->user(), $this->joueur($id));
        session()->flash('succes', 'Demande de retrait annulée.');
    }

    public function render(EffectifService $service)
    {
        $t = $this->equipe->tournoi;
        $licences = Licence::where('equipe_id', $this->equipe->id)->get()->keyBy('joueur_id');
        $joueurs = Joueur::with('poste')->where('equipe_id', $this->equipe->id)->orderByDesc('est_actif')->orderBy('nom')->orderBy('prenom')->get()
            ->each(fn (Joueur $j) => $j->setAttribute('licence', $licences->get($j->id)));

        return view('livewire.compte.effectif', [
            'joueurs' => $joueurs,
            'postes' => Poste::orderBy('nom')->pluck('nom', 'id'),
            'tournoi' => $t,
            'actifs' => $service->nombreActifs($this->equipe),
            'plafond' => $service->plafond($this->equipe),
            'restantes' => $service->placesRestantes($this->equipe),
            'modifiable' => $service->peutModifierEffectif($this->equipe),
            'regles' => EffectifService::regles($this->equipe),
            'gratuites' => $t ? Licence::gratuitesRestantes($this->equipe, $t) : null,
            'payantes' => $t ? Licence::payantesRestantes($this->equipe, $t) : null,
        ])->title('Effectif de '.$this->equipe->nom.' | Mondialito Sports');
    }
}
