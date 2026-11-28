@php $restantes = $o->placesRestantes(); @endphp
<a href="{{ route('billetterie.offre', $o) }}" wire:navigate wire:key="offre-{{ $o->id }}"
   class="ms-carte ms-focus group flex flex-col overflow-hidden hover:ring-ms-bleu/40">
    @if ($o->image)
        <img src="{{ asset('storage/'.$o->image) }}" alt="" loading="lazy" decoding="async" class="aspect-[16/9] w-full object-cover">
    @endif
    <div class="relative bg-ms-navy px-5 py-4 text-white">
        <span class="absolute inset-y-0 right-0 w-3 bg-[radial-gradient(circle_at_right,transparent_6px,var(--color-ms-fond,#F3F5FC)_6.5px)] bg-[length:12px_16px] bg-repeat-y" aria-hidden="true"></span>
        <p class="text-lg font-bold leading-snug">{{ $o->libelle }}</p>
        @if ($o->fixture)
            <p class="mt-1 text-sm text-white/75">
                {{ $o->fixture->equipeDomicile?->nom ?? 'À définir' }} – {{ $o->fixture->equipeExterieur?->nom ?? 'À définir' }}
                @if ($o->fixture->date_planifie) · {{ $o->fixture->date_planifie->translatedFormat('D j M, H\hi') }} @endif
            </p>
        @endif
    </div>
    <div class="flex flex-1 items-end justify-between gap-3 px-5 py-4">
        <div>
            <p class="ms-score text-xl">{{ $o->prixFormate() }}</p>
            @if ($o->prix > 0)<p class="text-xs text-ms-gris">par billet</p>@endif
        </div>
        <div class="text-right text-xs text-ms-gris">
            @if ($restantes !== null && $restantes <= 30)<p class="font-semibold text-ms-direct">Plus que {{ $restantes }} place{{ $restantes > 1 ? 's' : '' }}</p>@endif
            @if ($o->vente_fin_at)<p>Vente jusqu’au {{ $o->vente_fin_at->translatedFormat('j M, H\hi') }}</p>@endif
        </div>
    </div>
    <span class="border-t border-ms-ligne px-5 py-3 text-sm font-semibold text-ms-bleu group-hover:bg-ms-ciel/50">Réserver</span>
</a>
