<?php

namespace App\Livewire\Billetterie;

use App\Models\OffreBillet;
use App\Services\BilletterieService;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Component;

/** Page d'une offre de billets : présentation, partage et achat. */
#[Layout('layouts.public')]
class Offre extends Component
{
    public OffreBillet $offre;

    public int $quantite = 1;
    public string $titulaire = '';

    public function mount(OffreBillet $offre): void
    {
        abort_unless($offre->est_active, 404);
        $this->offre = $offre->load(['tournoi', 'fixture.equipeDomicile', 'fixture.equipeExterieur']);
        $this->titulaire = (string) auth()->user()?->name;
    }

    public function commander(BilletterieService $billetterie)
    {
        $user = auth()->user();
        if (! $user) {
            session()->put('url.intended', route('billetterie.offre', $this->offre));

            return $this->redirectRoute('login');
        }
        if (! $user->hasVerifiedEmail()) {
            return $this->redirectRoute('verification.notice');
        }

        $this->validate([
            'quantite' => ['required', 'integer', 'min:1', 'max:'.$this->offre->max_par_commande],
            'titulaire' => ['required', 'string', 'min:3', 'max:120'],
        ], [
            'titulaire.required' => 'Indiquez le nom inscrit sur les billets.',
            'titulaire.min' => 'Indiquez le nom complet.',
        ]);

        $cle = 'billets:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($cle, 10), 429);
        RateLimiter::hit($cle, 300);

        $commande = $billetterie->commander($this->offre, $user, $this->quantite, $this->titulaire);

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
        Seo::page('Billets « '.$o->libelle.' » ('.$o->prixFormate().') : réservez en ligne et payez avec Wave. Billet nominatif avec QR code.', $o->image);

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

        return view('livewire.billetterie.offre', [
            'restantes' => $o->placesRestantes(),
            'enVente' => $o->estEnVente(),
        ])->title($titre.' | Billetterie');
    }
}
