<?php

namespace App\Livewire\Public;

use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Illuminate\Support\Facades\Mail;

#[Layout('layouts.public')]
#[Title('Contact — Mondialito Sports')]
class Contact extends Component
{
    #[Validate('required|min:2|max:80')]
    public string $nom = '';

    #[Validate('required|email|max:120')]
    public string $email = '';

    #[Validate('required|min:10|max:800')]
    public string $message = '';

    public bool $envoye = false;

    /** Champ piège : invisible pour les visiteurs, rempli par les robots de spam. */
    public string $site_web = '';

    public function envoyer(): void
    {
        $this->validate();

        if ($this->site_web !== '') {   // robot : on fait comme si tout allait bien
            $this->envoye = true;

            return;
        }

        $cle = 'contact:'.request()->ip();
        if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($cle, 5)) {
            $this->addError('envoi', 'Trop de messages envoyés. Réessayez dans quelques minutes ou écrivez-nous sur WhatsApp.');

            return;
        }
        \Illuminate\Support\Facades\RateLimiter::hit($cle, 600);

        try {
            \Illuminate\Support\Facades\Mail::to(config('mondialito.email'))
                ->send(new \App\Mail\MessageContact($this->nom, $this->email, $this->message));
        } catch (\Throwable $e) {
            report($e);
            $this->addError('envoi', 'Le message n’a pas pu partir. Réessayez plus tard ou écrivez-nous sur WhatsApp.');

            return;
        }

        $this->envoye = true;
        $this->reset(['nom', 'email', 'message']);
    }

    public function render()
    {
        \App\Support\Seo::page('Contactez Mondialito Sports pour organiser un tournoi, inscrire une équipe, devenir partenaire ou nous poser une question.');

        return view('livewire.public.contact');
    }
}