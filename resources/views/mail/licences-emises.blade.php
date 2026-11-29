@php $l0 = $licences->first(); @endphp
<x-mail::message>
# {{ $licences->count() > 1 ? 'Licences activées' : 'Licence activée' }}

{{ $licences->count() > 1 ? 'Les '.$licences->count().' licences' : 'La licence' }} de l’équipe **{{ $l0?->equipe?->nom }}** pour **{{ $l0?->tournoi?->nom }}** {{ $licences->count() > 1 ? 'sont actives' : 'est active' }}.
Chaque joueur a **son propre QR code** : l’arbitre ou l’organisation le scanne pour vérifier la licence.

@foreach ($licences as $l)
<x-mail::panel>
**{{ trim(($l->joueur?->prenom ?? '').' '.($l->joueur?->nom ?? '')) }}** · licence {{ $l->numero_licence }}

@php $png = \App\Support\QrPng::donnees(route('licences.show', $l->numero_licence)); @endphp
@if ($png)
<img src="{{ $message->embedData($png, 'qr-'.$l->numero_licence.'.png', 'image/png') }}" alt="QR code de la licence {{ $l->numero_licence }}" width="200" height="200" style="display:block;margin:12px auto;">
@endif

[Voir la licence]({{ route('licences.show', $l->numero_licence) }})
</x-mail::panel>
@endforeach

Les QR codes sont aussi joints : vous pouvez les envoyer à chaque joueur.

@if ($l0?->tournoi)
<x-mail::button :url="route('tournois.licences', $l0->tournoi)">
Voir les licences de mon équipe
</x-mail::button>
@endif
</x-mail::message>
