@props(['p', 'masque' => false, 'masquable' => true])
{{-- Ligne de paiement : statut, montant, et les actions permises (payer, annuler si toutes les conditions sont réunies, cacher). --}}
@php
    $couleurs = ['valide' => 'bg-green-100 text-green-800', 'refuse' => 'bg-orange-100 text-orange-800', 'en_verification' => 'bg-ms-ciel text-ms-bleu', 'en_attente' => 'bg-ms-jaune/60 text-ms-navy', 'annule' => 'bg-[#F3F5FC] text-ms-gris'];
    $annulable = $p->peutEtreAnnuleParClient();
@endphp
<article {{ $attributes->class(['rounded-3xl bg-white p-4 ring-1 ring-ms-ligne', 'opacity-60' => $masque]) }}>
    <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus flex items-start gap-4 rounded-2xl">
        <span class="min-w-0 flex-1">
            <span class="block font-bold leading-snug">{{ $p->libelle() }}</span>
            <span class="mt-0.5 block text-sm text-ms-gris"><span class="font-mono">{{ $p->reference }}</span> · {{ $p->created_at->translatedFormat('j M Y') }}</span>
        </span>
        <span class="shrink-0 text-right">
            <span class="ms-score block text-lg">{{ $p->montantFormate() }}</span>
            <span class="mt-1 inline-block rounded-full px-2.5 py-0.5 text-xs font-bold {{ $couleurs[$p->statut->value] ?? '' }}">{{ $p->statut->label() }}</span>
        </span>
    </a>
    @if ($annulable || $masquable)
        <div class="mt-3 flex flex-wrap items-start justify-end gap-2 border-t border-ms-ligne pt-3">
            @if ($annulable)
                <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full bg-ms-bleu px-4 text-sm font-bold text-white hover:bg-ms-navy">Payer</a>
                <x-ms.annuler-achat :paiement="$p" :action="'annuler(\''.$p->reference.'\')'" compact />
            @endif
            @if ($masquable && ! $annulable)
                <x-espace.bouton-masquer :id="$p->id" :masque="$masque" />
            @endif
        </div>
    @endif
</article>
