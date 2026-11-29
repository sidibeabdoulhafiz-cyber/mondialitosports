<x-mail::message>
# {{ $commande->tickets->count() > 1 ? 'Vos billets sont prêts' : 'Votre billet est prêt' }}

Bonjour {{ \Illuminate\Support\Str::of($commande->user?->name)->before(' ') }},

voici {{ $commande->tickets->count() > 1 ? 'vos '.$commande->tickets->count().' billets' : 'votre billet' }} pour **{{ $commande->offre?->libelle }}**{{ $commande->offre?->tournoi ? ' ('.$commande->offre->tournoi->nom.')' : '' }}.
Chaque personne présente **son propre QR code** à l’entrée. Un QR code ne sert qu’une fois.

@foreach ($commande->tickets as $t)
<x-mail::panel>
**{{ $t->titulaire }}** · billet {{ $t->numero }}

@php $png = \App\Support\QrPng::donnees($t->lienControle()); @endphp
@if ($png)
<img src="{{ $message->embedData($png, 'qr-'.$t->numero.'.png', 'image/png') }}" alt="QR code du billet {{ $t->numero }}" width="220" height="220" style="display:block;margin:12px auto;">
@endif

[Ouvrir ce billet]({{ route('billets.show', $t) }})
</x-mail::panel>
@endforeach

Les QR codes sont aussi joints à ce message : vous pouvez les transférer à chaque personne (WhatsApp, e-mail).

<x-mail::button :url="route('compte')">
Voir mes billets
</x-mail::button>
</x-mail::message>
