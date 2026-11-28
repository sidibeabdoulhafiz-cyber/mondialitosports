<x-mail::message>
@if ($paiement->statut === \App\Enums\StatutPaiement::Valide)
# Paiement validé

Bonjour {{ \Illuminate\Support\Str::of($paiement->user?->name)->before(' ') }},

nous avons bien reçu votre paiement de **{{ $paiement->montantFormate() }}** (référence {{ $paiement->reference }}).

**{{ $paiement->payable?->libellePaiement() }}** : c’est confirmé.
@else
# Justificatif à renvoyer

Bonjour {{ \Illuminate\Support\Str::of($paiement->user?->name)->before(' ') }},

nous n’avons pas pu valider votre justificatif (référence {{ $paiement->reference }}).

<x-mail::panel>
{{ $paiement->motif_refus }}
</x-mail::panel>

Vous pouvez envoyer un nouveau justificatif depuis la page de votre paiement.
@endif

<x-mail::button :url="route('paiements.suivi', $paiement)">
Voir mon paiement
</x-mail::button>
</x-mail::message>
