<x-mail::message>
# {{ $d->libelleType() }}

**{{ $d->nom }}**@if ($d->structure) ({{ $d->structure }})@endif vous a écrit depuis le site. Référence **{{ $d->reference }}**.

@if ($d->sujet)
**Sujet :** {{ $d->sujet }}
@endif

<x-mail::panel>
{!! nl2br(e($d->message)) !!}
</x-mail::panel>

<x-mail::table>
| | |
|:--|:--|
| E-mail | {{ $d->email }} |
@if ($d->telephone)
| Téléphone | {{ $d->telephone }} |
@endif
@foreach (($d->details ?? []) as $cle => $valeur)
@if (filled($valeur))
| {{ \App\Support\ChampsContact::libelle($cle) }} | {{ is_array($valeur) ? implode(', ', $valeur) : $valeur }} |
@endif
@endforeach
</x-mail::table>

<x-mail::button :url="$lien">
Suivre la demande dans l’administration
</x-mail::button>

Vous pouvez aussi répondre à cet e-mail : la réponse partira directement à {{ $d->email }}. Pensez alors à le noter dans la demande.
</x-mail::message>
