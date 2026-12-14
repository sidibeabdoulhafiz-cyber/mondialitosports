<?php

namespace App\Livewire\Compte;

use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Licence;
use App\Models\Poste;
use App\Services\Carrieres;
use App\Services\EffectifService;
use Illuminate\Support\Facades\Storage;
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

    /** Entraîneur (coach) de l'équipe : seul son nom est publié. */
    public string $coachPrenom = '';

    public string $coachNom = '';

    public function mount(Equipe $equipe, EffectifService $service): void
    {
        $this->equipe = $equipe;
        $this->garde(lecture: true);
        $this->coachPrenom = (string) $equipe->entraineur?->prenom;
        $this->coachNom = (string) $equipe->entraineur?->nom;
    }

    public function enregistrerEntraineur(): void
    {
        if (! $this->garde()) {
            return;
        }
        $this->validate(['coachPrenom' => ['nullable', 'string', 'max:60'], 'coachNom' => ['nullable', 'string', 'max:60']]);
        $e = app(Carrieres::class)->definirEntraineur($this->equipe, $this->coachPrenom, $this->coachNom, auth()->user());
        session()->flash('succes', $e ? 'Entraîneur enregistré : '.$e->nomComplet().'.' : 'Entraîneur retiré.');
        $this->equipe->refresh();
    }

    /**
     * Joueurs des autres équipes de ce président (tournois précédents) qui ne sont pas encore dans cet effectif :
     * les reprendre garde leur carrière.
     */
    private function anciensJoueurs()
    {
        if (! $this->equipe->president_id) {
            return collect();
        }
        $deja = Joueur::where('equipe_id', $this->equipe->id)->whereNotNull('sportif_id')->pluck('sportif_id');

        return Joueur::with(['sportif', 'equipe.tournoi'])->whereNotNull('sportif_id')->whereNotIn('sportif_id', $deja)
            ->whereHas('equipe', fn ($q) => $q->where('president_id', $this->equipe->president_id)->whereKeyNot($this->equipe->id))
            ->orderByDesc('id')->get()->unique('sportif_id')->sortBy(fn ($j) => $j->nom.' '.$j->prenom)->values();
    }

    public function reprendre(int $joueurId): void
    {
        if (! $this->garde()) {
            return;
        }
        $ancien = $this->anciensJoueurs()->firstWhere('id', $joueurId);
        abort_unless($ancien, 404);
        try {
            $j = $this->service()->ajouter(auth()->user(), $this->equipe, [
                'prenom' => $ancien->prenom, 'nom' => $ancien->nom, 'poste_id' => $ancien->poste_id,
                'dorsard' => Joueur::where('equipe_id', $this->equipe->id)->where('dorsard', $ancien->dorsard)->exists() ? null : $ancien->dorsard,
                'date_naissance' => $ancien->date_naissance?->toDateString(),
            ]);
        } catch (ValidationException $e) {
            session()->flash('erreur', collect($e->errors())->flatten()->first());

            return;
        }
        // Même personne : la fiche rejoint explicitement la carrière de l'ancien joueur.
        if ($j->sportif_id !== $ancien->sportif_id) {
            $j->forceFill(['sportif_id' => $ancien->sportif_id])->saveQuietly();
        }
        session()->flash('succes', $ancien->prenom.' '.$ancien->nom.' a rejoint l’effectif, avec sa carrière.');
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
            'date_naissance' => ['nullable', 'date', 'before_or_equal:'.now()->subYears(EffectifService::AGE_MINIMUM)->toDateString(), 'after:'.now()->subYears(70)->toDateString()],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=120,min_height=120'],
        ], [
            'photo.image' => 'Choisissez une photo (JPG, PNG ou WebP).',
            'photo.mimes' => 'Formats acceptés : JPG, PNG ou WebP.',
            'photo.max' => 'La photo ne doit pas dépasser 5 Mo.',
            'photo.dimensions' => 'Photo trop petite : 120 × 120 pixels au minimum.',
            'prenom.required' => 'Indiquez le prénom du joueur.',
            'nom.required' => 'Indiquez le nom du joueur.',
            'dorsard.max' => 'Numéro de maillot entre 0 et 99.',
            'date_naissance.before_or_equal' => 'Un joueur doit avoir au moins '.EffectifService::AGE_MINIMUM.' ans : vérifiez la date de naissance.',
            'date_naissance.after' => 'Date de naissance invraisemblable : vérifiez l’année.',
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
                $j = $this->joueur($this->edition);
                $ancienne = $j->photo;
                $this->service()->corriger($u, $j, $d);
                if ($ancienne && array_key_exists('photo', $d) && $d['photo'] !== $ancienne) {
                    $this->service()->supprimerPhotoOrpheline($ancienne);   // pas de vieux fichiers sur le disque
                }
                $message = 'Joueur corrigé.';
            } else {
                $this->service()->ajouter($u, $this->equipe, $d);
                $message = trim($d['prenom'].' '.$d['nom']).' est ajouté à l’effectif.';
            }
        } catch (ValidationException $e) {
            if (filled($d['photo'] ?? null)) {
                Storage::disk('public')->delete($d['photo']);   // pas de fichier orphelin
            }
            throw $e;
        }
        $this->fermer();
        session()->flash('succes', $message);
    }

    /** Licence d'un clic depuis l'effectif : offerte ou achetée d'avance ; sinon, direction la page d'achat. */
    public function licence(int $id)
    {
        if (! $this->garde()) {
            return null;
        }
        $t = $this->equipe->tournoi;
        abort_unless($t && $this->equipe->statut?->value === 'approuve', 403);
        $j = Joueur::where('equipe_id', $this->equipe->id)->actifs()->findOrFail($id);
        $l = Licence::attribuer($this->equipe, $t, $j);
        if (! $l) {
            session()->flash('succes', 'Plus de licence offerte ni achetée en réserve : achetez-en pour '.trim($j->prenom.' '.$j->nom).'.');

            return $this->redirectRoute('compte.licences', $this->equipe, navigate: true);
        }
        if ($l->wasRecentlyCreated) {
            \App\Mail\LicencesEmises::envoyer(auth()->user(), collect([$l]));
        }
        $this->dispatch('ms-annonce', message: 'Licence '.($l->est_gratuit ? 'offerte' : 'achetée').' attribuée à '.trim($j->prenom.' '.$j->nom).'.');

        return null;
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
        $licences = Licence::where('equipe_id', $this->equipe->id)->when($t, fn ($q) => $q->where('tournoi_id', $t->id))->get()->keyBy('joueur_id');
        $joueurs = Joueur::with('poste')->where('equipe_id', $this->equipe->id)->orderByDesc('est_actif')->orderBy('nom')->orderBy('prenom')->get()
            ->each(fn (Joueur $j) => $j->setAttribute('licence', $licences->get($j->id)));

        return view('livewire.compte.effectif', [
            'joueurs' => $joueurs,
            'anciens' => $this->anciensJoueurs(),
            'postes' => Poste::orderBy('nom')->pluck('nom', 'id'),
            'tournoi' => $t,
            'actifs' => $service->nombreActifs($this->equipe),
            'plafond' => $service->plafond($this->equipe),
            'restantes' => $service->placesRestantes($this->equipe),
            'modifiable' => $service->peutModifierEffectif($this->equipe),
            'regles' => EffectifService::regles($this->equipe),
            'gratuites' => $t ? Licence::gratuitesRestantes($this->equipe, $t) : null,
            'payantes' => $t ? Licence::payantesRestantes($this->equipe, $t) : null,
            'reserve' => $t ? Licence::reserve($this->equipe, $t) : 0,
        ])->title('Effectif de '.$this->equipe->nom.' | Mondialito Sports');
    }
}
