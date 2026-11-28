<?php

namespace App\Livewire\Admin\Billetterie;

use App\Enums\RoleUser;
use App\Models\CommandeBillet;
use App\Models\User;
use App\Models\Fixture;
use App\Models\OffreBillet;
use App\Models\Tournoi;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts::app')]
#[Title('Billetterie')]
class GestionBilletterie extends Component
{
    public ?int $offreId = null;
    public ?int $tournoi_id = null;
    public ?int $fixture_id = null;
    public string $libelle = '';
    public string $description = '';
    public ?int $prix = null;
    public ?int $quota = null;
    public int $max_par_commande = 10;
    public ?string $vente_fin_at = null;
    public bool $est_active = true;

    public ?int $commandesDe = null;   // offre dont on affiche les commandes

    public string $agentEmail = '';    // compte à nommer agent de contrôle

    protected function rules(): array
    {
        return [
            'tournoi_id' => 'required|exists:tournois,id',
            'fixture_id' => 'nullable|exists:fixtures,id',
            'libelle' => 'required|string|max:120',
            'description' => 'nullable|string|max:500',
            'prix' => 'required|integer|min:0|max:1000000',
            'quota' => 'nullable|integer|min:1|max:100000',
            'max_par_commande' => 'required|integer|min:1|max:50',
            'vente_fin_at' => 'nullable|date',
            'est_active' => 'boolean',
        ];
    }

    protected $messages = [
        'tournoi_id.required' => 'Choisissez le tournoi.',
        'libelle.required' => 'Donnez un nom à l’offre (ex. : Tribune — finale).',
        'prix.required' => 'Indiquez le prix (0 pour une entrée gratuite sur réservation).',
    ];

    public function nouvelle(): void
    {
        $this->reinitialiser();
        $this->tournoi_id = Tournoi::actif()?->id;
        Flux::modal('offre')->show();
    }

    public function modifier(int $id): void
    {
        $o = OffreBillet::findOrFail($id);
        $this->reinitialiser();
        $this->offreId = $o->id;
        $this->fill($o->only(['tournoi_id', 'fixture_id', 'libelle', 'prix', 'quota', 'max_par_commande', 'est_active']));
        $this->description = (string) $o->description;
        $this->vente_fin_at = $o->vente_fin_at?->format('Y-m-d\TH:i');
        Flux::modal('offre')->show();
    }

    public function updatedTournoiId(): void
    {
        $this->fixture_id = null;
    }

    public function enregistrer(): void
    {
        $data = $this->validate();
        $data['vente_fin_at'] = $data['vente_fin_at'] ?: null;
        $data['description'] = $data['description'] ?: null;
        if ($data['fixture_id'] && ! Fixture::whereKey($data['fixture_id'])->where('tournoi_id', $data['tournoi_id'])->exists()) {
            $this->addError('fixture_id', 'Ce match n’appartient pas au tournoi choisi.');

            return;
        }

        $o = $this->offreId ? OffreBillet::findOrFail($this->offreId) : new OffreBillet;
        if ($o->exists && $data['quota'] !== null && $data['quota'] < $o->placesPrises()) {
            $this->addError('quota', 'Déjà '.$o->placesPrises().' places réservées : le quota ne peut pas être plus bas.');

            return;
        }
        $o->fill($data)->save();

        Flux::modal('offre')->close();
        Flux::toast(variant: 'success', text: $this->offreId ? 'Offre mise à jour.' : 'Offre créée. Partagez son lien pour lancer la vente.');
        $this->reinitialiser();
    }

    public function basculer(int $id): void
    {
        $o = OffreBillet::findOrFail($id);
        $o->update(['est_active' => ! $o->est_active]);
        Flux::toast(text: $o->est_active ? 'Vente ouverte.' : 'Vente suspendue.');
    }

    public function voirCommandes(int $id): void
    {
        $this->commandesDe = $id;
        Flux::modal('commandes')->show();
    }

    /** Annule une commande et ses billets (le remboursement éventuel se fait hors du site). */
    public function annulerCommande(int $id): void
    {
        DB::transaction(function () use ($id) {
            $c = CommandeBillet::lockForUpdate()->findOrFail($id);
            $c->tickets()->where('statut', 'valide')->update(['statut' => 'annule']);
            $c->forceFill(['statut' => 'annulee'])->save();
        });
        Flux::toast(text: 'Commande annulée : ses places sont libérées et ses billets ne passent plus au contrôle.');
    }

    /** Un agent de contrôle crée d'abord son compte sur le site ; l'administration lui donne ensuite ce rôle. */
    public function ajouterAgent(): void
    {
        $this->validate(['agentEmail' => 'required|email'], ['agentEmail.required' => 'Indiquez l’e-mail du compte.', 'agentEmail.email' => 'Adresse e-mail invalide.']);
        $u = User::where('email', strtolower(trim($this->agentEmail)))->first();
        if (! $u) {
            $this->addError('agentEmail', 'Aucun compte avec cet e-mail : la personne doit d’abord créer son compte sur le site.');

            return;
        }
        if ($u->estAdmin()) {
            $this->addError('agentEmail', 'Ce compte est administrateur : il peut déjà contrôler les billets.');

            return;
        }
        $u->forceFill(['role' => RoleUser::Controleur])->save();
        $this->reset('agentEmail');
        Flux::toast(variant: 'success', text: $u->name.' peut maintenant contrôler les billets.');
    }

    public function retirerAgent(int $id): void
    {
        $u = User::where('role', RoleUser::Controleur)->findOrFail($id);
        $u->forceFill(['role' => RoleUser::Spectateur])->save();
        Flux::toast(text: $u->name.' n’est plus agent de contrôle.');
    }

    private function reinitialiser(): void
    {
        $this->reset(['offreId', 'tournoi_id', 'fixture_id', 'libelle', 'description', 'prix', 'quota', 'max_par_commande', 'vente_fin_at', 'est_active']);
        $this->resetValidation();
    }

    public function render()
    {
        $offres = OffreBillet::with(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur'])
            ->withSum(['commandes as vendus' => fn ($q) => $q->where('statut', 'payee')], 'quantite')
            ->withSum(['commandes as recette' => fn ($q) => $q->where('statut', 'payee')], 'montant')
            ->withCount(['tickets as entres' => fn ($q) => $q->where('statut', 'utilise')])
            ->latest()->get();

        return view('livewire.admin.billetterie.gestion-billetterie', [
            'offres' => $offres,
            'tournois' => Tournoi::orderByDesc('date_debut')->get(['id', 'nom']),
            'matchs' => $this->tournoi_id
                ? Fixture::with(['equipeDomicile', 'equipeExterieur'])->where('tournoi_id', $this->tournoi_id)->orderBy('date_planifie')->get()
                : collect(),
            'agents' => User::where('role', RoleUser::Controleur)->orderBy('name')->get(['id', 'name', 'email']),
            'commandes' => $this->commandesDe
                ? CommandeBillet::with(['user', 'paiements'])->where('offre_billet_id', $this->commandesDe)->latest()->get()
                : collect(),
        ]);
    }
}
