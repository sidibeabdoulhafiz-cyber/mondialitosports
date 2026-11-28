<x-mail::message>
# Nouveau message depuis le site

**{{ $nom }}** ({{ $email }}) vous a écrit :

<x-mail::panel>
{!! nl2br(e($texte)) !!}
</x-mail::panel>

Répondez simplement à cet e-mail : la réponse partira directement à {{ $email }}.
</x-mail::message>
