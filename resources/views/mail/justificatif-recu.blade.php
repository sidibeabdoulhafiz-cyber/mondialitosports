<x-mail::message>
# Paiement à vérifier

**{{ $paiement->payable?->libellePaiement() }}**

<x-mail::table>
| | |
|:--|:--|
| Référence | {{ $paiement->reference }} |
| Montant attendu | {{ $paiement->montantFormate() }} |
| Montant du reçu | {{ $paiement->montantFormate($paiement->montant_declare) }} |
| N° de transaction | {{ $paiement->transaction_id }} |
| Client | {{ $paiement->user?->name }} {{ $paiement->telephone ? '— '.$paiement->telephone : '' }} |
</x-mail::table>

Vérifiez la transaction dans votre application Wave Business, puis validez ou refusez.

<x-mail::button :url="\App\Filament\Resources\Paiements\PaiementResource::getUrl('index')">
Vérifier le paiement
</x-mail::button>
</x-mail::message>
