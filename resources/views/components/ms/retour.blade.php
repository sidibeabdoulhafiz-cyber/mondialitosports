@props(['secours' => route('accueil'), 'libelle' => 'Retour', 'fermer' => false, 'theme' => 'clair'])
{{-- Bouton « Retour » : revient à la page précédente du site, sinon à la page de secours. « Fermer » (×) fait de même. --}}
@php
    $classes = $theme === 'sombre'
        ? 'text-white/90 ring-white/30 hover:bg-white/10'
        : 'text-ms-navy ring-ms-ligne bg-white hover:bg-ms-fond';
@endphp
<div {{ $attributes->class('flex items-center justify-between gap-3 print:hidden') }}>
    <button type="button" x-data x-on:click="window.msRetour(@js($secours))"
        class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full px-4 text-sm font-semibold ring-1 {{ $classes }}">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
        {{ $libelle }}
    </button>
    @if ($fermer)
        <button type="button" x-data x-on:click="window.msRetour(@js($secours))" aria-label="Fermer"
            class="ms-focus grid size-11 place-items-center rounded-full ring-1 {{ $classes }}">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    @endif
</div>
