@props(['placeholder' => 'Rechercher', 'nbMasques' => 0])
{{-- Recherche + bascule des éléments cachés, communes aux listes de l'espace. --}}
<div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center">
    <label class="relative block flex-1">
        <span class="sr-only">{{ $placeholder }}</span>
        <svg class="pointer-events-none absolute left-4 top-1/2 size-5 -translate-y-1/2 text-ms-gris" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
        <input type="search" wire:model.live.debounce.350ms="recherche" placeholder="{{ $placeholder }}" autocomplete="off" enterkeyhint="search"
            class="block min-h-12 w-full rounded-2xl border border-ms-ligne bg-white pl-12 pr-4 text-base placeholder:text-ms-gris/70 focus:border-ms-bleu focus:outline-none focus:ring-4 focus:ring-ms-bleu/15">
    </label>
    {{ $slot }}
    @if ($nbMasques > 0)
        <label class="inline-flex min-h-12 cursor-pointer items-center gap-2.5 rounded-2xl bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne">
            <input type="checkbox" wire:model.live="voirMasques" class="size-5 rounded border-ms-ligne text-ms-bleu">
            Afficher les éléments cachés ({{ $nbMasques }})
        </label>
    @endif
</div>
