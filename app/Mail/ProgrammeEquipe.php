<?php

namespace App\Mail;

use App\Models\Equipe;
use App\Models\Phase;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Au président : les rencontres de son équipe (ou son exemption et sa raison) après un tirage ou une programmation. */
class ProgrammeEquipe extends Mailable
{
    public function __construct(public Equipe $equipe, public Collection $matchs, public string $contexte, public ?string $exemption = null, public ?Phase $phase = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->contexte.' · '.$this->equipe->nom.' · '.($this->equipe->tournoi?->nom ?? 'Mondialito Sports'),
            replyTo: [new Address(config('mondialito.email'), 'Mondialito Sports')],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.programme-equipe', with: [
            'lien' => $this->equipe->tournoi ? route('tournois.matchs', $this->equipe->tournoi) : url('/'),
        ]);
    }
}
