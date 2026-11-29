<?php

namespace App\Mail;

use App\Models\CommandeBillet;
use App\Support\QrPng;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** À l'acheteur : un QR code par billet (dans le message et en pièces jointes). */
class BilletsEmis extends Mailable
{
    public function __construct(public CommandeBillet $commande) {}

    public function envelope(): Envelope
    {
        $n = $this->commande->tickets->count();

        return new Envelope(subject: ($n > 1 ? 'Vos '.$n.' billets' : 'Votre billet').' · '.($this->commande->offre?->libelle ?? 'Mondialito Sports'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.billets-emis');
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return $this->commande->tickets->map(function ($t) {
            $png = QrPng::donnees($t->lienControle());

            return $png ? Attachment::fromData(fn () => $png, 'billet-'.$t->numero.'.png')->withMime('image/png') : null;
        })->filter()->values()->all();
    }
}
