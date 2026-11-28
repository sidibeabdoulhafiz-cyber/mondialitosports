@php $joue = $f->score_domicile !== null && $f->score_exterieur !== null && $f->statut->value !== 'planifie'; @endphp
<div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-2.5 last:border-0 dark:border-zinc-800">
    <div class="w-20 shrink-0 text-xs text-zinc-500">
        <p class="font-semibold text-zinc-700 dark:text-zinc-200">{{ $f->date_planifie?->translatedFormat('D j M') ?? '—' }}</p>
        <p>{{ $f->date_planifie?->format('H\hi') }}</p>
    </div>
    <div class="grid min-w-0 flex-1 grid-cols-[1fr_auto_1fr] items-center gap-2 text-sm">
        <span class="truncate text-right font-medium">{{ $f->equipeDomicile?->nom ?? 'À définir' }}</span>
        @if ($joue)
            <span class="rounded bg-[#000A67] px-2 py-0.5 text-xs font-bold tabular-nums text-white">{{ $f->score_domicile }} – {{ $f->score_exterieur }}</span>
        @else
            <span class="text-xs text-zinc-400">contre</span>
        @endif
        <span class="truncate font-medium">{{ $f->equipeExterieur?->nom ?? 'À définir' }}</span>
    </div>
    <span class="hidden w-20 truncate text-right text-xs text-zinc-500 sm:block">{{ $f->poule?->nom ?? $f->phase?->nom }}</span>
    @if ($bouton)
        <flux:button size="xs" variant="primary" :href="route('admin.match.feuille-match', $f->id)" wire:navigate>Score</flux:button>
    @endif
</div>
