<x-mail::message>
# {{ $objet }}

**{{ $nom }}** vous a écrit depuis le site.

<x-mail::panel>
{!! nl2br(e($texte)) !!}
</x-mail::panel>

<x-mail::table>
| | |
|:--|:--|
| E-mail | {{ $email }} |
@if ($telephone)
| Téléphone | {{ $telephone }} |
@endif
</x-mail::table>

Répondez simplement à cet e-mail : la réponse partira directement à {{ $email }}.
</x-mail::message>
