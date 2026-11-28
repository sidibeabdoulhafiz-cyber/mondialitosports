<?php

namespace App\Mail;

use App\Models\Paiement;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** À l'administration : un justificatif de paiement attend une vérification. */
class JustificatifRecu extends Mailable
{
    public function __construct(public Paiement $paiement) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Paiement à vérifier | '.$this->paiement->reference.' ('.$this->paiement->montantFormate().')');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.justificatif-recu');
    }
}
