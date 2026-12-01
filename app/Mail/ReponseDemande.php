<?php

namespace App\Mail;

use App\Models\DemandeContact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Réponse de l'équipe à une demande de contact, depuis l'administration (pièce jointe facultative). */
class ReponseDemande extends Mailable
{
    public function __construct(public DemandeContact $demande, public string $texte, public ?string $piece = null, public ?string $nomPiece = null) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Re : votre demande '.$this->demande->reference.' · Mondialito Sports',
            replyTo: [new Address(config('mondialito.email'), 'Mondialito Sports')],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.reponse-demande', with: ['d' => $this->demande, 'texte' => $this->texte]);
    }

    public function attachments(): array
    {
        return $this->piece ? [Attachment::fromStorageDisk('local', $this->piece)->as($this->nomPiece ?: basename($this->piece))] : [];
    }
}
