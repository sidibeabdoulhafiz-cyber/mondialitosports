<?php

namespace App\Mail;

use App\Models\Licence;
use App\Support\QrPng;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Support\Collection;

/** Au président d'équipe : un QR code de vérification par licence (dans le message et en pièces jointes). */
class LicencesEmises extends Mailable
{
    /** @param  Collection<int, Licence>  $licences */
    public function __construct(public Collection $licences) {}

    public function envelope(): Envelope
    {
        $n = $this->licences->count();
        $equipe = $this->licences->first()?->equipe?->nom;

        return new Envelope(subject: ($n > 1 ? $n.' licences activées' : 'Licence activée').($equipe ? ' · '.$equipe : ''));
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.licences-emises');
    }

    /** @return array<int, Attachment> */
    public function attachments(): array
    {
        return $this->licences->map(function (Licence $l) {
            $png = QrPng::donnees(route('licences.show', $l->numero_licence));

            return $png ? Attachment::fromData(fn () => $png, 'licence-'.$l->numero_licence.'.png')->withMime('image/png') : null;
        })->filter()->values()->all();
    }

    /** Envoie l'e-mail sans jamais bloquer l'action en cours. */
    public static function envoyer(?\App\Models\User $destinataire, Collection $licences): void
    {
        if (! $destinataire?->email || $licences->isEmpty()) {
            return;
        }
        try {
            \Illuminate\Support\Facades\Mail::to($destinataire)->send(new self($licences->load(['joueur', 'equipe', 'tournoi'])));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Licences non envoyées par e-mail : '.$e->getMessage());
        }
    }
}
