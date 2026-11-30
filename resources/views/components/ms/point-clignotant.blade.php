{{-- Point qui clignote pour attirer l'œil (immobile si l'appareil demande moins d'animations). couleur : jaune (sur fond bleu) ou rouge. --}}
@props(['couleur' => 'jaune'])
@php $c = $couleur === 'rouge' ? 'bg-ms-direct' : 'bg-ms-jaune'; @endphp
<span {{ $attributes->merge(['class' => 'relative flex size-2.5']) }} aria-hidden="true">
    <span class="absolute inline-flex size-full rounded-full {{ $c }} opacity-75 motion-safe:animate-ping"></span>
    <span class="relative inline-flex size-2.5 rounded-full {{ $c }} ring-2 ring-white"></span>
</span>
