<?php

namespace App\Livewire\Public;

use App\Services\ContactService;
use App\Support\ChampsContact;
use App\Support\Seo;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Page Contact : trois formulaires guidés (organisation de tournoi ; communication, publicité, couverture médiatique ;
 * autre demande). Chaque demande reçoit une référence, est suivie dans l'administration et confirmée par e-mail.
 */
#[Layout('layouts.public')]
#[Title('Contact | Mondialito Sports')]
class Contact extends Component
{
    #[Url(as: 'demande')]
    public string $type = 'organisation';

    public string $nom = '';
    public string $email = '';
    public string $telephone = '';
    public string $structure = '';
    public string $sujet = '';
    public string $message = '';

    /** Champs propres au formulaire choisi. */
    public array $details = ['services' => []];

    public bool $envoye = false;
    public string $reference = '';
    public string $emailEnvoye = '';

    /** Champ piège : invisible pour les visiteurs, rempli par les robots de spam. */
    public string $site_web = '';

    protected function rules(): array
    {
        $tel = ['string', 'regex:/^[0-9 +().-]{8,20}$/'];

        return [
            'type' => 'required|in:'.implode(',', array_keys(\App\Models\DemandeContact::TYPES)),
            'nom' => 'required|string|min:2|max:80',
            'email' => 'required|email|max:120',
            'telephone' => [$this->type === 'autre' ? 'nullable' : 'required', ...$tel],
            'structure' => [$this->type === 'autre' ? 'nullable' : 'required', 'string', 'max:120'],
            'sujet' => [$this->type === 'autre' ? 'required' : 'nullable', 'string', 'max:160'],
            'message' => 'required|string|min:10|max:2000',
        ] + ChampsContact::regles($this->type);
    }

    protected function messages(): array
    {
        return [
            'nom.required' => 'Indiquez votre nom.',
            'email.required' => 'Indiquez votre adresse e-mail pour recevoir la réponse.',
            'email.email' => 'Cette adresse e-mail n’est pas valide.',
            'telephone.required' => 'Indiquez un numéro pour que nous puissions vous rappeler.',
            'telephone.regex' => 'Numéro de téléphone invalide.',
            'structure.required' => $this->type === 'organisation' ? 'Indiquez le club, l’association ou la structure qui organise.' : 'Indiquez votre entreprise ou votre marque.',
            'sujet.required' => 'Indiquez le sujet de votre demande.',
            'message.required' => 'Écrivez votre message.',
            'message.min' => 'Votre message est un peu court : donnez-nous quelques détails.',
            'details.ville.required' => 'Indiquez la ville du tournoi.',
            'details.discipline.required' => 'Choisissez la discipline.',
            'details.nb_equipes.required' => 'Indiquez le nombre d’équipes attendu.',
            'details.nb_equipes.min' => 'Au moins 2 équipes.',
            'details.periode.required' => 'Indiquez la période souhaitée (ex. : mars 2027).',
            'details.besoin.required' => 'Choisissez votre besoin.',
        ];
    }

    public function updatedType(): void
    {
        $this->resetValidation();
    }

    public function envoyer(ContactService $contact): void
    {
        if (! array_key_exists($this->type, \App\Models\DemandeContact::TYPES)) {
            $this->type = 'autre';
        }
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

        $d = $contact->creer([
            'type' => $this->type, 'nom' => trim($this->nom), 'email' => trim($this->email),
            'telephone' => trim($this->telephone) ?: null, 'structure' => trim($this->structure) ?: null,
            'sujet' => trim($this->sujet) ?: null, 'message' => trim($this->message),
            'details' => ChampsContact::lisibles($this->type, $this->details),
        ]);

        $this->reference = $d->reference;
        $this->emailEnvoye = $d->email;
        $this->envoye = true;
        $this->reset(['nom', 'email', 'telephone', 'structure', 'sujet', 'message', 'details']);
    }

    public function nouveauMessage(): void
    {
        $this->reset(['envoye', 'emailEnvoye', 'reference']);
        $this->resetValidation();
    }

    public function render()
    {
        Seo::page('Contactez Mondialito Sports : organisation de tournoi, communication, publicité, couverture médiatique. Chaque demande reçoit une référence et une réponse sous 48 heures.');

        return view('livewire.public.contact', [
            'disciplines' => \App\Models\TypeTournoi::orderBy('nom')->pluck('nom')->unique()->values(),
        ]);
    }
}
