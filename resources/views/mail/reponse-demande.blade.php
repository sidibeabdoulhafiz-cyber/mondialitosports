<x-mail::message>
# Votre demande {{ $d->reference }}

Bonjour {{ \Illuminate\Support\Str::of($d->nom)->before(' ') }},

{!! nl2br(e($texte)) !!}

Pour nous répondre, utilisez simplement « Répondre » : votre message arrivera à l’équipe Mondialito Sports avec votre référence.

L’équipe Mondialito Sports
</x-mail::message>
