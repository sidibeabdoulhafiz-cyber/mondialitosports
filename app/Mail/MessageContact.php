<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Message envoyé depuis le formulaire de contact du site, vers la boîte Mondialito. */
class MessageContact extends Mailable
{
    public function __construct(public string $nom, public string $email, public string $texte) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Message du site — '.$this->nom,
            replyTo: [new Address($this->email, $this->nom)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.message-contact');
    }
}
