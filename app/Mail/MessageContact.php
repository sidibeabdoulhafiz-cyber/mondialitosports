<?php

namespace App\Mail;

use App\Models\DemandeContact;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Alerte à l'équipe Mondialito : nouvelle demande de contact (référence, détails, lien vers l'administration). */
class MessageContact extends Mailable
{
    public function __construct(public DemandeContact $demande) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: '['.$this->demande->libelleType().'] '.$this->demande->reference.' · '.$this->demande->nom,
            replyTo: [new Address($this->demande->email, $this->demande->nom)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.message-contact', with: [
            'd' => $this->demande,
            'lien' => url('/admin/demandes-contact/'.$this->demande->id),
        ]);
    }
}
