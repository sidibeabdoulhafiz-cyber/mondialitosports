<?php

namespace App\Mail;

use App\Models\DemandeContact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Accusé de réception au demandeur, avec sa référence. « Répondre » écrit à l'adresse de contact Mondialito. */
class AccuseReceptionContact extends Mailable
{
    public function __construct(public DemandeContact $demande) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Votre demande '.$this->demande->reference.' est bien reçue · Mondialito Sports',
            replyTo: [new Address(config('mondialito.email'), 'Mondialito Sports')],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.accuse-reception-contact', with: ['d' => $this->demande]);
    }
}
