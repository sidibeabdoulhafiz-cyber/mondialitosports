<?php

namespace App\Livewire\Billetterie;

use App\Models\OffreBillet;
use App\Services\BilletterieService;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Page d'une offre de billets : présentation, partage et achat. */
class Offre extends Component
{
    public OffreBillet $offre;

    public int $quantite = 1;

    /** Un nom par billet : chaque billet a son propre QR code. */
    public array $titulaires = [''];

    public function mount(OffreBillet $offre): void
    {
        abort_unless($offre->est_active, 404);
        $this->offre = $offre->load(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur']);
        $this->titulaires = [(string) auth()->user()?->name];
        $this->reprendreSaisie();
    }

    private function cleSaisie(): string
    {
        return 'achat_billets.'.$this->offre->id;
    }

    /** Retour de la connexion : le nombre de billets et les noms déjà tapés sont remis en place. */
    private function reprendreSaisie(): void
    {
        $saisie = session($this->cleSaisie());
        if (! is_array($saisie)) {
            return;
        }
        $this->quantite = (int) $saisie['quantite'];
        $this->titulaires = $saisie['titulaires'];
        $this->changerQuantite(0);   // des places ont pu partir entre-temps
        if (trim($this->titulaires[0]) === '') {
            $this->titulaires[0] = (string) auth()->user()?->name;
        }
    }

    /** Ajuste la liste des noms au nombre de billets choisi. */
    public function updatedQuantite(): void
    {
        $this->quantite = max(1, min((int) $this->quantite, (int) $this->offre->max_par_commande));
        $this->titulaires = array_slice(array_pad($this->titulaires, $this->quantite, ''), 0, $this->quantite);
    }

    public function changerQuantite(int $delta): void
    {
        $max = min($this->offre->max_par_commande, $this->offre->placesRestantes() ?? $this->offre->max_par_commande);
        $this->quantite = max(1, min($max, $this->quantite + $delta));
        $this->updatedQuantite();
    }

    public function commander(BilletterieService $billetterie)
    {
        $user = auth()->user();
        if (! $user) {
            $this->updatedQuantite();
            session()->put($this->cleSaisie(), [
                'quantite' => $this->quantite,
                'titulaires' => array_map(fn ($n) => is_string($n) ? mb_substr($n, 0, 120) : '', array_values($this->titulaires)),
            ]);
            session()->put('url.intended', route('billetterie.offre', $this->offre));

            return $this->redirectRoute('login');
        }

        $this->updatedQuantite();
        $this->validate([
            'quantite' => ['required', 'integer', 'min:1', 'max:'.$this->offre->max_par_commande],
            'titulaires' => ['required', 'array', 'size:'.$this->quantite],
            'titulaires.*' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'titulaires.*.required' => 'Indiquez le nom de la personne pour ce billet.',
            'titulaires.*.min' => 'Indiquez le nom complet.',
        ]);

        $cle = 'billets:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($cle, 10), 429);
        RateLimiter::hit($cle, 300);

        $commande = $billetterie->commander($this->offre, $user, $this->quantite, $this->titulaires);
        session()->forget($this->cleSaisie());

        if ($commande->statut === 'payee') {
            session()->flash('succes', 'Vos billets sont prêts. Présentez le QR code à l’entrée.');

            return $this->redirectRoute('compte', navigate: true);
        }

        return $this->redirectRoute('paiements.suivi', $commande->paiements()->latest('id')->first(), navigate: true);
    }

    public function render()
    {
        $o = $this->offre;
        $titre = $o->libelle.' | '.($o->tournoi?->nom ?? 'Mondialito Sports');
        Seo::page('Billets « '.$o->libelle.' » ('.$o->prixFormate().') : réservez et payez en ligne. Billet nominatif avec QR code.', $o->image);

        $debut = $o->fixture?->date_planifie ?? $o->tournoi?->date_debut;
        if ($debut) {
            Seo::jsonLd([
                '@type' => 'SportsEvent',
                'name' => $titre,
                'startDate' => \Illuminate\Support\Carbon::parse($debut)->toIso8601String(),
                'eventStatus' => 'https://schema.org/EventScheduled',
                'location' => ['@type' => 'Place', 'name' => $o->tournoi?->ville?->nom ?? config('mondialito.ville'), 'address' => config('mondialito.ville')],
                'organizer' => ['@type' => 'Organization', 'name' => 'Mondialito Sports', 'url' => url('/')],
                'offers' => ['@type' => 'Offer', 'price' => $o->prix, 'priceCurrency' => 'XOF', 'url' => route('billetterie.offre', $o),
                    'availability' => $o->estEnVente() ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut'],
            ]);
        }

        $vue = view('livewire.billetterie.offre', [
            'restantes' => $o->placesRestantes(),
            'enVente' => $o->estEnVente(),
        ])->title($titre.' | Billetterie');

        // Une offre appartient à un tournoi : elle s'affiche dans l'espace de ce tournoi (barre, onglets, pied de page)
        return $o->tournoi ? $vue->layout('layouts.tournoi', ['tournoi' => $o->tournoi]) : $vue->layout('layouts.public');
    }
}
