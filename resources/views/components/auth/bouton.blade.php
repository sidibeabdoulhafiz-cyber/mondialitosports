@props(['attente' => 'Un instant…'])
{{-- Bouton d'envoi : se grise et change de texte pendant l'envoi (pas de double clic). --}}
<button type="submit" x-bind:disabled="envoi"
    {{ $attributes->class('ms-focus flex min-h-14 w-full items-center justify-center gap-2 rounded-full bg-ms-bleu px-6 text-base font-bold text-white shadow-lg shadow-ms-bleu/25 transition hover:bg-ms-navy disabled:cursor-wait disabled:opacity-70') }}>
    <svg x-show="envoi" x-cloak class="size-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".3" stroke-width="3"/><path d="M21 12a9 9 0 0 0-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
    <span x-show="!envoi">{{ $slot }}</span>
    <span x-show="envoi" x-cloak>{{ $attente }}</span>
</button>
