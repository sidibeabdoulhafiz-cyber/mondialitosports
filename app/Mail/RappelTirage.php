<?php

namespace App\Mail;

use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Rappel du tirage au sort envoyé aux présidents d'équipe. */
class RappelTirage extends Mailable
{
    public function __construct(public Tournoi $tournoi, public User $president) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Rappel : tirage au sort '.mb_strtolower($this->tournoi->compteTirage() ?? '').' · '.$this->tournoi->nom);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.rappel-tirage', with: [
            'prenom' => \Illuminate\Support\Str::of($this->president->name)->before(' '),
            'quand' => ucfirst($this->tournoi->tirage_at->translatedFormat('l j F')).' à '.$this->tournoi->tirage_at->format('H\hi'),
            'lien' => route('tournois.show', $this->tournoi),
        ]);
    }
}
