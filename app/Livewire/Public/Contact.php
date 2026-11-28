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

    public function envoyer(): void
    {
        $this->validate();

        // Mail::to('contact@mondialito.ci')->send(new \App\Mail\ContactMail(
        //     $this->nom,
        //     $this->email,
        //     $this->message,
        // ));

        $this->envoye = true;
        $this->reset(['nom', 'email', 'message']);
    }

    public function render()
    {
        \App\Support\Seo::page('Contactez Mondialito Sports pour organiser un tournoi, inscrire une équipe, devenir partenaire ou nous poser une question.');

        return view('livewire.public.contact');
    }
}