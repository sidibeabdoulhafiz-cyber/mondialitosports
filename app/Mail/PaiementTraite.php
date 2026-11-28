<?php

namespace App\Mail;

use App\Enums\StatutPaiement;
use App\Models\Paiement;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Au client : son paiement est validé, ou son justificatif est refusé (avec le motif). */
class PaiementTraite extends Mailable
{
    public function __construct(public Paiement $paiement) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->paiement->statut === StatutPaiement::Valide
            ? 'Paiement validé — '.$this->paiement->reference
            : 'Justificatif à renvoyer — '.$this->paiement->reference);
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.paiement-traite');
    }
}
