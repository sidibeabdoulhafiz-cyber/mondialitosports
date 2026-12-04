{{-- Buteurs attribués / buts du score, pour un match terminé (forfait : rien à attribuer) --}}
@php
    $total = $f->statut?->value === 'termine' && $f->score_domicile !== null && ! $f->forfait ? (int) $f->score_domicile + (int) $f->score_exterieur : 0;
    $faits = (int) ($f->buts_count ?? 0);
@endphp
@if ($total > 0)
    <span @class(['inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset',
        'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-500/10 dark:text-success-400' => $faits >= $total,
        'bg-warning-50 text-warning-700 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-400' => $faits < $total])
        title="{{ $faits >= $total ? 'Tous les buts ont leur buteur' : ($total - $faits).' but(s) sans buteur : à compléter avant de publier' }}">
        <x-filament::icon :icon="$faits >= $total ? 'heroicon-m-check' : 'heroicon-m-exclamation-triangle'" class="size-3.5" />
        Buteurs {{ min($faits, $total) }}/{{ $total }}
    </span>
@endif
