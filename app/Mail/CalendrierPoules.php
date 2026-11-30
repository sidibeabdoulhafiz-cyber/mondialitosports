<?php

namespace App\Mail;

use App\Models\Tournoi;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Calendrier des matchs de poules envoyé aux présidents d'équipe (PDF joint + image de la 1re page). */
class CalendrierPoules extends Mailable
{
    public function __construct(public Tournoi $tournoi, public User $president, public string $pdf, public string $nomFichier, public ?string $image = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Calendrier des matchs de poules · '.$this->tournoi->nom);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.calendrier-poules', with: [
            'prenom' => \Illuminate\Support\Str::of($this->president->name)->before(' '),
            'lien' => route('tournois.matchs', $this->tournoi),
        ]);
    }

    public function attachments(): array
    {
        return array_values(array_filter([
            Attachment::fromData(fn () => $this->pdf, $this->nomFichier.'.pdf')->withMime('application/pdf'),
            $this->image ? Attachment::fromData(fn () => file_get_contents($this->image), $this->nomFichier.'.jpg')->withMime('image/jpeg') : null,
        ]));
    }
}
