<?php

namespace App\Livewire\Billets;

use App\Models\Ticket;
use App\Services\BilletterieService;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Contrôle à l'entrée. L'agent scanne le QR code avec l'appareil photo de son téléphone :
 * la page s'ouvre sur ce billet. Il peut aussi saisir le numéro (B-XXXXXX).
 * Réservé aux administrateurs et aux comptes « contrôleur ».
 */
#[Layout('layouts.espace')]
#[Title('Contrôle des billets | Mondialito Sports')]
class Controle extends Component
{
    public ?Ticket $ticket = null;
    public ?\App\Models\Licence $licence = null;
    public string $numero = '';
    public ?bool $resultat = null;
    public string $message = '';

    public function mount(?string $code = null): void
    {
        abort_unless(auth()->user()?->can('controler-billets'), 403, 'Page réservée aux agents de contrôle Mondialito.');
        if ($code) {
            $this->ticket = Ticket::with('offre.tournoi')->where('code', $code)->first();
            if (! $this->ticket) {
                [$this->resultat, $this->message] = [false, 'Billet inconnu : ce QR code n’a pas été émis par Mondialito Sports.'];
            }
        }
    }

    /**
     * Texte lu par la caméra (ou tapé) : lien d'un billet, lien d'une licence, ou numéro (B-XXXXXX / MS-2026-XXXXX).
     */
    public function ouvrir(string $texte): void
    {
        $this->reset(['ticket', 'licence', 'resultat', 'message']);
        $texte = trim(mb_substr($texte, 0, 500));
        $chemin = (string) (parse_url($texte, PHP_URL_PATH) ?? '');

        if (preg_match('#/controle/([A-Za-z0-9]{40})$#', $chemin, $m)) {
            $this->ticket = Ticket::with('offre.tournoi')->where('code', $m[1])->first();
            if (! $this->ticket) {
                [$this->resultat, $this->message] = [false, 'Billet inconnu : ce QR code n’a pas été émis par Mondialito Sports.'];
            }

            return;
        }
        if (preg_match('#/licence/([A-Za-z0-9\-]{4,30})$#', $chemin, $m) || preg_match('/^MS-\d{4}-[A-Z0-9]{5}$/i', $texte, $m2)) {
            $numero = strtoupper($m[1] ?? $texte);
            $this->licence = \App\Models\Licence::with(['joueur', 'equipe', 'tournoi'])->where('numero_licence', $numero)->first();
            if (! $this->licence) {
                [$this->resultat, $this->message] = [false, 'Licence inconnue : '.$numero.'.'];
            }

            return;
        }
        $this->numero = $texte;
        $this->chercher();
    }

    public function chercher(): void
    {
        $this->reset(['licence']);
        $n = strtoupper(trim($this->numero));
        if (preg_match('/^MS-\d{4}-[A-Z0-9]{5}$/', $n)) {
            $this->ouvrir($n);

            return;
        }
        $n = str_starts_with($n, 'B-') ? $n : 'B-'.$n;
        $this->ticket = Ticket::with('offre.tournoi')->where('numero', $n)->first();
        [$this->resultat, $this->message] = $this->ticket ? [null, ''] : [false, 'Aucun billet ne porte le numéro '.$n.'.'];
    }

    public function valider(BilletterieService $billetterie): void
    {
        abort_unless($this->ticket, 404);
        [$this->resultat, $this->message] = $billetterie->valider($this->ticket, auth()->user());
        $this->ticket->refresh();
    }

    public function suivant(): void
    {
        $this->reset(['ticket', 'licence', 'numero', 'resultat', 'message']);
        $this->dispatch('controle-suivant');
    }

    public function render()
    {
        Seo::page(indexable: false);

        return view('livewire.billets.controle');
    }
}
