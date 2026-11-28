@php
    $statuts = ['' => 'Tous', 'encours' => 'En cours', 'planifie' => 'À jouer', 'reporte' => 'Reportés', 'termine' => 'Joués', 'annule' => 'Annulés'];
    $couleurs = ['planifie' => 'zinc', 'encours' => 'green', 'termine' => 'blue', 'reporte' => 'amber', 'annule' => 'red'];
    $libelles = ['planifie' => 'À jouer', 'encours' => 'En cours', 'termine' => 'Terminé', 'reporte' => 'Reporté', 'annule' => 'Annulé'];
@endphp
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <flux:heading size="xl">Matchs et résultats</flux:heading>
            <flux:text class="mt-1">Saisissez les scores au fil de la journée : le classement se met à jour tout seul.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="ouvrirModal()">Nouveau match</flux:button>
    </div>

    {{-- Filtres --}}
    <div class="grid gap-3 sm:grid-cols-3">
        <flux:select wire:model.live="tournoi_id" label="Tournoi">
            @foreach ($tournois as $tournoi)
                <option value="{{ $tournoi->id }}">{{ $tournoi->nom }}</option>
            @endforeach
        </flux:select>
        <flux:select wire:model.live="phase_id" label="Phase">
            <option value="">Toutes les phases</option>
            @foreach ($phases as $phase)
                <option value="{{ $phase->id }}">{{ $phase->nom }}</option>
            @endforeach
        </flux:select>
        @if ($phaseSelectionnee && $phaseSelectionnee->type->value === 'groupes')
            <flux:select wire:model.live="poule_id" label="Poule">
                <option value="">Toutes les poules</option>
                @foreach ($phaseSelectionnee->poules as $poule)
                    <option value="{{ $poule->id }}">{{ $poule->nom }}</option>
                @endforeach
            </flux:select>
        @endif
    </div>

    <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrer par statut">
        @foreach ($statuts as $cle => $libelle)
            @php $n = $cle === '' ? $compteurs->sum() : ($compteurs[$cle] ?? 0); @endphp
            @if ($cle === '' || $n > 0)
                <flux:button size="sm" :variant="$statut === $cle ? 'primary' : 'outline'" wire:click="filtrerStatut('{{ $cle }}')">
                    {{ $libelle }} <span class="ml-1 tabular-nums opacity-70">{{ $n }}</span>
                </flux:button>
            @endif
        @endforeach
    </div>

    @if ($oublies > 0)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-200">
            <span><strong>{{ $oublies }} match{{ $oublies > 1 ? 's' : '' }}</strong> commencé{{ $oublies > 1 ? 's' : '' }} depuis plus de 2 h sans résultat final.</span>
            <flux:button size="sm" wire:click="filtrerStatut('encours')">Les voir</flux:button>
        </div>
    @endif

    {{-- Liste --}}
    <flux:card class="overflow-hidden p-0">
        @forelse ($fixtures as $f)
            @php $joue = $f->score_domicile !== null && $f->score_exterieur !== null && $f->statut->value !== 'planifie'; @endphp
            <div class="grid grid-cols-[1fr_auto] items-center gap-x-4 gap-y-2 border-b border-zinc-100 px-4 py-3 last:border-0 hover:bg-zinc-50 md:grid-cols-[110px_1fr_150px_auto] dark:border-zinc-800 dark:hover:bg-zinc-800/50" wire:key="f-{{ $f->id }}">
                {{-- Quand / où --}}
                <div class="col-span-2 flex items-center gap-2 text-xs text-zinc-500 md:col-span-1 md:block">
                    <p class="font-semibold text-zinc-800 dark:text-zinc-100">{{ $f->date_planifie?->translatedFormat('D j M') ?? 'Date à fixer' }}</p>
                    <p>{{ $f->date_planifie?->format('H\hi') }}@if ($f->num_match) · n° {{ $f->num_match }}@endif</p>
                </div>

                {{-- Rencontre --}}
                <div class="col-span-2 min-w-0 md:col-span-1">
                    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                        <p class="truncate text-right text-sm font-semibold">{{ $f->equipeDomicile?->nom ?? 'À définir' }}</p>
                        @if ($joue)
                            <span class="rounded-md bg-[#000A67] px-2.5 py-1 text-sm font-bold tabular-nums text-white">{{ $f->score_domicile }} – {{ $f->score_exterieur }}</span>
                        @else
                            <span class="px-2 text-xs font-semibold text-zinc-400">contre</span>
                        @endif
                        <p class="truncate text-sm font-semibold">{{ $f->equipeExterieur?->nom ?? 'À définir' }}</p>
                    </div>
                    <p class="mt-1 truncate text-center text-xs text-zinc-500">
                        {{ $f->poule?->nom ?? $f->phase?->nom ?? '' }}@if ($f->terrain) · {{ $f->terrain }}@endif
                    </p>
                </div>

                {{-- Statut --}}
                <div class="hidden md:block">
                    <flux:badge size="sm" :color="$couleurs[$f->statut->value] ?? 'zinc'">{{ $libelles[$f->statut->value] ?? '—' }}</flux:badge>
                </div>

                {{-- Actions --}}
                <div class="col-span-2 flex items-center justify-end gap-1 md:col-span-1">
                    <span class="mr-auto md:hidden"><flux:badge size="sm" :color="$couleurs[$f->statut->value] ?? 'zinc'">{{ $libelles[$f->statut->value] ?? '—' }}</flux:badge></span>
                    @if (in_array($f->statut->value, ['planifie', 'encours', 'termine'], true))
                        <flux:button size="sm" :variant="$f->statut->value === 'termine' ? 'ghost' : 'primary'" icon="pencil-square" wire:click="saisirScore({{ $f->id }})">
                            {{ $f->statut->value === 'termine' ? 'Feuille' : 'Score' }}
                        </flux:button>
                    @endif
                    <flux:dropdown align="end">
                        <flux:button size="sm" variant="ghost" icon="ellipsis-horizontal" aria-label="Autres actions" />
                        <flux:menu>
                            <flux:menu.item icon="eye" wire:click="voir({{ $f->id }})">Voir le match</flux:menu.item>
                            <flux:menu.item icon="pencil" wire:click="ouvrirModalEdit({{ $f->id }})">Modifier (date, terrain, équipes)</flux:menu.item>
                            <flux:menu.separator />
                            @if ($f->statut->value !== 'encours')<flux:menu.item icon="play" wire:click="changerStatut({{ $f->id }}, 'encours')">Démarrer le match</flux:menu.item>@endif
                            @if ($f->statut->value !== 'termine')<flux:menu.item icon="flag" wire:click="changerStatut({{ $f->id }}, 'termine')" wire:confirm="Le score affiché ({{ (int) $f->score_domicile }} – {{ (int) $f->score_exterieur }}) devient le résultat final. Continuer ?">Terminer le match</flux:menu.item>@endif
                            @if ($f->statut->value !== 'reporte')<flux:menu.item icon="clock" wire:click="changerStatut({{ $f->id }}, 'reporte')">Reporter</flux:menu.item>@endif
                            @if ($f->statut->value !== 'annule')<flux:menu.item icon="x-mark" wire:click="changerStatut({{ $f->id }}, 'annule')">Annuler le match</flux:menu.item>@endif
                            <flux:menu.separator />
                            <flux:menu.item icon="trash" variant="danger" wire:click="supprimer({{ $f->id }})" wire:confirm="Supprimer ce match ? Action irréversible.">Supprimer</flux:menu.item>
                        </flux:menu>
                    </flux:dropdown>
                </div>
            </div>
        @empty
            <div class="px-4 py-14 text-center">
                <flux:icon name="calendar" class="mx-auto mb-3 size-10 text-zinc-300" />
                <flux:heading>Aucun match dans cette liste</flux:heading>
                <flux:text class="mt-1">Les matchs de poule se créent en une fois depuis « Poules » → « Générer les matchs ».</flux:text>
            </div>
        @endforelse
    </flux:card>

    @if ($fixtures->hasPages())
        {{ $fixtures->links() }}
    @endif

    <livewire:admin.fixtures.create-fixture />
</div>
