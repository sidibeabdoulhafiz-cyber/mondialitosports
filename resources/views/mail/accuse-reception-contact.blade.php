<x-mail::message>
# Merci {{ \Illuminate\Support\Str::of($d->nom)->before(' ') }}, votre demande est bien reçue

Votre référence : **{{ $d->reference }}** ({{ $d->libelleType() }}).

Notre équipe vous répond sous 48 heures. Rappelez cette référence si vous nous contactez par WhatsApp ou par téléphone.

<x-mail::panel>
{!! nl2br(e(\Illuminate\Support\Str::limit($d->message, 600))) !!}
</x-mail::panel>

Pour compléter votre demande, répondez simplement à cet e-mail.

L’équipe Mondialito Sports
</x-mail::message>
