<?php

namespace App\Livewire\Admin\Votes;

use App\Models\Tournoi;
use App\Models\Vote;
use App\Models\VoteCandidat;
use Flux\Flux;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts::app')]
#[Title('Votes')]
class GestionVotes extends Component
{
    use WithFileUploads;

    // Campagne
    public ?int $voteId = null;
    public ?int $tournoi_id = null;
    public string $titre = '';
    public string $description = '';
    public int $prix_voix = 0;
    public int $max_voix_par_achat = 50;
    public ?string $debut_at = null;
    public ?string $fin_at = null;
    public bool $resultats_publics = true;

    // Candidats de la campagne ouverte
    public ?int $candidatsDe = null;
    public string $cNom = '';
    public string $cPrecision = '';
    public $cPhoto = null;

    public function nouvelle(): void
    {
        $this->reinitialiser();
        $this->tournoi_id = Tournoi::actif()?->id;
        Flux::modal('vote')->show();
    }

    public function modifier(int $id): void
    {
        $v = Vote::findOrFail($id);
        $this->reinitialiser();
        $this->voteId = $v->id;
        $this->fill($v->only(['tournoi_id', 'titre', 'prix_voix', 'max_voix_par_achat', 'resultats_publics']));
        $this->description = (string) $v->description;
        $this->debut_at = $v->debut_at?->format('Y-m-d\TH:i');
        $this->fin_at = $v->fin_at?->format('Y-m-d\TH:i');
        Flux::modal('vote')->show();
    }

    public function enregistrer(): void
    {
        $data = $this->validate([
            'tournoi_id' => 'nullable|exists:tournois,id',
            'titre' => 'required|string|max:140',
            'description' => 'nullable|string|max:1000',
            'prix_voix' => 'required|integer|min:0|max:100000',
            'max_voix_par_achat' => 'required|integer|min:1|max:1000',
            'debut_at' => 'nullable|date',
            'fin_at' => 'nullable|date|after:debut_at',
            'resultats_publics' => 'boolean',
        ], ['titre.required' => 'Donnez un titre (ex. : Meilleur joueur du tournoi).', 'fin_at.after' => 'La clôture doit suivre l’ouverture.']);
        foreach (['debut_at', 'fin_at', 'description', 'tournoi_id'] as $k) {
            $data[$k] = $data[$k] ?: null;
        }

        $v = $this->voteId ? Vote::findOrFail($this->voteId) : new Vote;
        if ($v->exists && $v->participations()->exists() && (int) $v->prix_voix !== $data['prix_voix']) {
            $this->addError('prix_voix', 'Des voix ont déjà été données : le prix ne peut plus changer.');

            return;
        }
        if (! $v->exists) {
            $base = Str::slug($data['titre']) ?: 'vote';
            $slug = $base;
            for ($i = 2; Vote::where('slug', $slug)->exists(); $i++) {
                $slug = $base.'-'.$i;
            }
            $data['slug'] = $slug;
        }
        $v->fill($data)->save();

        Flux::modal('vote')->close();
        Flux::toast(variant: 'success', text: $this->voteId ? 'Vote mis à jour.' : 'Vote créé (non publié). Ajoutez les candidats puis publiez-le.');
        if (! $this->voteId) {
            $this->candidats($v->id);
        }
        $this->reinitialiser();
    }

    public function publier(int $id): void
    {
        $v = Vote::withCount('candidats')->findOrFail($id);
        if (! $v->est_publie && $v->candidats_count < 2) {
            Flux::toast(variant: 'warning', text: 'Ajoutez au moins deux candidats avant de publier.');

            return;
        }
        $v->update(['est_publie' => ! $v->est_publie]);
        Flux::toast(text: $v->est_publie ? 'Vote publié sur le site.' : 'Vote retiré du site.');
    }

    public function cloturer(int $id): void
    {
        Vote::findOrFail($id)->update(['fin_at' => now()]);
        Flux::toast(text: 'Vote clos.');
    }

    public function candidats(int $id): void
    {
        $this->candidatsDe = $id;
        $this->reset(['cNom', 'cPrecision', 'cPhoto']);
        Flux::modal('candidats')->show();
    }

    public function ajouterCandidat(): void
    {
        $this->validate([
            'cNom' => 'required|string|max:120',
            'cPrecision' => 'nullable|string|max:120',
            'cPhoto' => 'nullable|image|max:2048',
        ], ['cNom.required' => 'Indiquez le nom du candidat.']);

        $v = Vote::findOrFail($this->candidatsDe);
        $v->candidats()->create([
            'nom' => $this->cNom,
            'precision' => $this->cPrecision ?: null,
            'photo' => $this->cPhoto?->store('votes', 'public'),
            'ordre' => (int) $v->candidats()->max('ordre') + 1,
        ]);
        $this->reset(['cNom', 'cPrecision', 'cPhoto']);
    }

    public function retirerCandidat(int $id): void
    {
        $c = VoteCandidat::where('vote_id', $this->candidatsDe)->findOrFail($id);
        if (\App\Models\VoteParticipation::where('vote_candidat_id', $c->id)->exists()) {
            Flux::toast(variant: 'warning', text: 'Ce candidat a déjà reçu des voix : il ne peut plus être retiré.');

            return;
        }
        if ($c->photo) {
            Storage::disk('public')->delete($c->photo);
        }
        $c->delete();
    }

    private function reinitialiser(): void
    {
        $this->reset(['voteId', 'tournoi_id', 'titre', 'description', 'prix_voix', 'max_voix_par_achat', 'debut_at', 'fin_at', 'resultats_publics']);
        $this->resetValidation();
    }

    public function render()
    {
        $ouvert = $this->candidatsDe ? Vote::find($this->candidatsDe) : null;

        return view('livewire.admin.votes.gestion-votes', [
            'votes' => Vote::with('tournoi')->withCount('candidats')
                ->withSum(['participations as voix' => fn ($q) => $q->where('statut', 'comptee')], 'voix')
                ->latest()->get(),
            'tournois' => Tournoi::orderByDesc('date_debut')->get(['id', 'nom']),
            'ouvert' => $ouvert,
            'listeCandidats' => $ouvert?->candidats()->get() ?? collect(),
            'totaux' => $ouvert?->totaux() ?? [],
        ]);
    }
}
