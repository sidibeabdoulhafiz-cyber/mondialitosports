<x-mail::message>
# {{ $contexte }}

Bonjour, voici le programme de **{{ $equipe->nom }}**@if ($phase) pour « {{ $phase->nom }} »@endif.

@if ($exemption)
<x-mail::panel>
**Votre équipe est exemptée de ce tour** et passe directement au tour suivant.

Raison : {{ $exemption }}
</x-mail::panel>
@endif

@if ($matchs->isNotEmpty())
<x-mail::table>
| Rencontre | Date et heure | Terrain |
|:--|:--|:--|
@foreach ($matchs as $m)
| {{ $m->equipeDomicile?->nom ?? 'À déterminer' }} – {{ $m->equipeExterieur?->nom ?? 'À déterminer' }} | {{ $m->date_planifie ? ucfirst($m->date_planifie->translatedFormat('l j F')).' à '.$m->date_planifie->format('H\hi') : 'À programmer' }} | {{ $m->terrain ?: 'À préciser' }} |
@endforeach
</x-mail::table>
@endif

Les horaires peuvent encore changer : le site est toujours à jour.

<x-mail::button :url="$lien">
Voir le calendrier
</x-mail::button>

L’équipe Mondialito Sports
</x-mail::message>
