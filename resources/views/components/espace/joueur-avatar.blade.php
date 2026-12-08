{{-- Photo ronde d'un joueur (ou ses initiales), avec son numéro de maillot en pastille --}}
@props(['joueur', 'taille' => 'md'])
@php
    $dim = ['sm' => 'size-10 text-xs', 'md' => 'size-12 text-sm', 'lg' => 'size-16 text-base'][$taille] ?? 'size-12 text-sm';
    $initiales = mb_strtoupper(mb_substr((string) $joueur->prenom, 0, 1).mb_substr((string) $joueur->nom, 0, 1));
@endphp
<span {{ $attributes->class(['relative shrink-0']) }}>
    @if ($joueur->photo)
        <img src="{{ asset('storage/'.$joueur->photo) }}" alt="" class="{{ $dim }} rounded-full object-cover ring-2 ring-white" loading="lazy" decoding="async">
    @else
        <span class="{{ $dim }} ms-titre grid place-items-center rounded-full bg-ms-ciel text-ms-bleu ring-2 ring-white" aria-hidden="true">{{ $initiales ?: '?' }}</span>
    @endif
    @if ($joueur->dorsard !== null)
        <span class="absolute -bottom-1 -right-2 grid h-6 min-w-6 place-items-center rounded-full bg-ms-navy px-1.5 text-xs font-bold leading-none tabular-nums text-white ring-2 ring-white" style="min-width: 1.5rem; height: 1.5rem; font-size: .75rem" aria-label="Maillot n° {{ $joueur->dorsard }}">{{ $joueur->dorsard }}</span>
    @endif
</span>
