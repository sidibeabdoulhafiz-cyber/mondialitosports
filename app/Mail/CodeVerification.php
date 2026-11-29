<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Code à 6 chiffres pour confirmer l'adresse e-mail et terminer l'inscription. */
class CodeVerification extends Mailable
{
    public function __construct(public User $user, public string $code) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->code.' : votre code Mondialito Sports');
    }

    public function content(): Content
    {
        return new Content(markdown: 'mail.code-verification', with: [
            'prenom' => \Illuminate\Support\Str::of($this->user->name)->before(' '),
            'lien' => route('email.code', ['email' => $this->user->email]),
            'minutes' => \App\Services\CodeVerificationService::DUREE_MINUTES,
        ]);
    }
}
