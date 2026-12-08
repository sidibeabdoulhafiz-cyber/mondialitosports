{{-- Photo ronde d'un joueur (ou ses initiales), avec son numéro de maillot en pastille centrée sous la photo.
     Positions en style direct : l'affichage ne dépend pas d'une feuille de styles récente. --}}
@props(['joueur', 'taille' => 'md'])
@php
    $dim = ['sm' => 'size-10 text-xs', 'md' => 'size-12 text-sm', 'lg' => 'size-16 text-base'][$taille] ?? 'size-12 text-sm';
    $initiales = mb_strtoupper(mb_substr((string) $joueur->prenom, 0, 1).mb_substr((string) $joueur->nom, 0, 1));
    $numero = $joueur->dorsard;
@endphp
<span {{ $attributes->class(['relative inline-block shrink-0']) }} style="{{ $numero !== null ? 'padding-bottom: 6px;' : '' }}">
    @if ($joueur->photo)
        <img src="{{ asset('storage/'.$joueur->photo) }}" alt="" class="{{ $dim }} block rounded-full object-cover ring-2 ring-white" loading="lazy" decoding="async">
    @else
        <span class="{{ $dim }} ms-titre grid place-items-center rounded-full bg-ms-ciel text-ms-bleu ring-2 ring-white" aria-hidden="true">{{ $initiales ?: '?' }}</span>
    @endif
    @if ($numero !== null)
        <span class="rounded-full bg-ms-navy font-bold text-white tabular-nums"
            style="position: absolute; left: 50%; bottom: 0; transform: translateX(-50%); min-width: 22px; height: 18px; padding: 0 5px; font-size: 11px; line-height: 18px; text-align: center; box-shadow: 0 0 0 2px #fff; white-space: nowrap;"
            aria-label="Maillot n° {{ $numero }}">{{ $numero }}</span>
    @endif
</span>
