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
#[Layout('layouts.public')]
#[Title('Contrôle des billets — Mondialito Sports')]
class Controle extends Component
{
    public ?Ticket $ticket = null;
    public string $numero = '';
    public ?bool $resultat = null;
    public string $message = '';

    public function mount(?string $code = null): void
    {
        abort_unless(auth()->user()?->peutControler(), 403, 'Page réservée aux agents de contrôle Mondialito.');
        if ($code) {
            $this->ticket = Ticket::with('offre.tournoi')->where('code', $code)->first();
            if (! $this->ticket) {
                [$this->resultat, $this->message] = [false, 'Billet inconnu : ce QR code n’a pas été émis par Mondialito Sports.'];
            }
        }
    }

    public function chercher(): void
    {
        $n = strtoupper(trim($this->numero));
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
        $this->reset(['ticket', 'numero', 'resultat', 'message']);
    }

    public function render()
    {
        Seo::page(indexable: false);

        return view('livewire.billets.controle');
    }
}
