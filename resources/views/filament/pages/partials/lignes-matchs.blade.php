{{-- Lignes de saisie : [['a' => Equipe, 'b' => Equipe, 'match' => ?Fixture, 'cle' => 'f12' | 'p3-5-8'], …] --}}
@php
    $champ = 'block rounded-lg border-0 bg-white px-2 py-1.5 text-sm text-gray-950 ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20';
    $score = $champ.' w-12 text-center font-bold tabular-nums';
@endphp
<ul class="space-y-2">
    @foreach ($lignes as $l)
        @php $f = $l['match']; $fait = $f && $f->statut?->value === 'termine'; $cle = $l['cle']; @endphp
        <li class="rounded-xl p-2 ring-1 {{ $fait ? 'bg-success-50/60 ring-success-200 dark:bg-success-500/5 dark:ring-success-500/20' : 'ring-gray-950/5 dark:ring-white/10' }}" wire:key="l-{{ $cle }}">
            <form wire:submit="enregistrer('{{ $cle }}')" class="flex flex-wrap items-center gap-2">
                <x-filament::icon :icon="$fait ? 'heroicon-s-check-circle' : ($f ? 'heroicon-o-clock' : 'heroicon-o-plus-circle')" @class(['size-5 shrink-0', 'text-success-600' => $fait, 'text-gray-400' => ! $fait]) />
                <span class="min-w-28 flex-1 truncate text-right text-sm font-semibold">{{ $l['a']?->nom }}</span>
                <input type="number" min="0" inputmode="numeric" wire:model="saisie.{{ $cle }}.sd" class="{{ $score }}" placeholder="–" aria-label="Buts {{ $l['a']?->nom }}"
                    x-on:input="if ($el.value.length) $el.parentElement.querySelector('[data-score2]')?.focus()">
                <span class="text-gray-400">-</span>
                <input type="number" min="0" inputmode="numeric" wire:model="saisie.{{ $cle }}.se" data-score2 class="{{ $score }}" placeholder="–" aria-label="Buts {{ $l['b']?->nom }}">
                <span class="min-w-28 flex-1 truncate text-sm font-semibold">{{ $l['b']?->nom }}</span>
                <span class="flex items-center gap-1" title="Tirs au but (seulement en cas de nul)">
                    <span class="text-xs text-gray-500">Tab</span>
                    <input type="number" min="0" wire:model="saisie.{{ $cle }}.td" class="{{ $score }} w-10" aria-label="Tirs au but {{ $l['a']?->nom }}">
                    <input type="number" min="0" wire:model="saisie.{{ $cle }}.te" class="{{ $score }} w-10" aria-label="Tirs au but {{ $l['b']?->nom }}">
                </span>
                <input type="date" wire:model="saisie.{{ $cle }}.jour" class="{{ $champ }}" aria-label="Date" x-on:change="$el.nextElementSibling?.focus()">
                <input type="time" wire:model="saisie.{{ $cle }}.heure" class="{{ $champ }}" aria-label="Heure">
                <x-filament::icon-button type="submit" icon="heroicon-m-check" color="success" label="Enregistrer" />
                @if ($f)
                    {{ ($this->evenementsAction)(['match' => $f->id]) }}
                    @if ($f->buts_count)<span class="text-xs text-gray-500">{{ $f->buts_count }} but(s)</span>@endif
                    {{ ($this->supprimerMatchAction)(['match' => $f->id]) }}
                @endif
            </form>
        </li>
    @endforeach
</ul>
