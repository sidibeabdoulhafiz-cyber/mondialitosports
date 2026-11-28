<?php

namespace App\Livewire\Public;

use App\Mail\MessageContact;
use App\Support\Seo;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.public')]
#[Title('Contact — Mondialito Sports')]
class Contact extends Component
{
    /** Objets proposés : ils apparaissent dans le titre de l'e-mail reçu, pour trier facilement. */
    public const OBJETS = [
        'tournoi' => 'Organiser un tournoi',
        'documents' => 'Documents de tournoi',
        'partenariat' => 'Partenariat ou publicité',
        'inscription' => 'Inscrire une équipe',
        'presse' => 'Presse ou actualité',
        'autre' => 'Autre demande',
    ];

    public string $objet = 'tournoi';
    public string $nom = '';
    public string $email = '';
    public string $telephone = '';
    public string $message = '';

    public bool $envoye = false;
    public string $emailEnvoye = '';

    /** Champ piège : invisible pour les visiteurs, rempli par les robots de spam. */
    public string $site_web = '';

    protected function rules(): array
    {
        return [
            'objet' => 'required|in:'.implode(',', array_keys(self::OBJETS)),
            'nom' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:120',
            'telephone' => ['nullable', 'string', 'regex:/^[0-9 +().-]{8,20}$/'],
            'message' => 'required|string|min:10|max:1500',
        ];
    }

    protected $messages = [
        'nom.required' => 'Indiquez votre nom.',
        'email.required' => 'Indiquez votre adresse e-mail pour recevoir la réponse.',
        'email.email' => 'Cette adresse e-mail n’est pas valide.',
        'telephone.regex' => 'Numéro de téléphone invalide.',
        'message.required' => 'Écrivez votre message.',
        'message.min' => 'Votre message est un peu court : donnez-nous quelques détails.',
    ];

    public function envoyer(): void
    {
        $this->validate();

        if ($this->site_web !== '') {   // robot : on fait comme si tout allait bien
            $this->envoye = true;

            return;
        }

        $cle = 'contact:'.request()->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            $this->addError('envoi', 'Trop de messages envoyés. Réessayez dans quelques minutes ou écrivez-nous sur WhatsApp.');

            return;
        }
        RateLimiter::hit($cle, 600);

        try {
            Mail::to(config('mondialito.email'))->send(new MessageContact(
                $this->nom, $this->email, $this->message, self::OBJETS[$this->objet], $this->telephone ?: null,
            ));
        } catch (\Throwable $e) {
            report($e);
            $this->addError('envoi', 'Le message n’a pas pu partir. Réessayez plus tard ou écrivez-nous sur WhatsApp.');

            return;
        }

        $this->emailEnvoye = $this->email;
        $this->envoye = true;
        $this->reset(['nom', 'email', 'telephone', 'message']);
    }

    public function nouveauMessage(): void
    {
        $this->reset(['envoye', 'emailEnvoye']);
        $this->resetValidation();
    }

    public function render()
    {
        Seo::page('Contactez Mondialito Sports : organisation de tournoi, rédaction de documents, partenariat, publicité, inscription d’équipe. Par WhatsApp, téléphone ou e-mail.');

        return view('livewire.public.contact');
    }
}
