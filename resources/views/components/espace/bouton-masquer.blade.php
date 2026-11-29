@props(['id', 'masque' => false])
{{-- Cacher un élément de la liste (rien n'est supprimé) ou le réafficher. --}}
@if ($masque)
    <button type="button" wire:click="reafficher({{ $id }})" class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ms-bleu ring-1 ring-ms-ligne hover:bg-ms-ciel" aria-label="Réafficher cet élément">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
        Réafficher
    </button>
@else
    <button type="button" wire:click="masquer({{ $id }})" class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ms-gris ring-1 ring-ms-ligne hover:bg-[#F3F5FC] hover:text-ms-navy" aria-label="Cacher cet élément">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.4 5.2A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.5 2 12 2 12s3.5 7 10 7c1.7 0 3.2-.4 4.5-1"/></svg>
        Cacher
    </button>
@endif
