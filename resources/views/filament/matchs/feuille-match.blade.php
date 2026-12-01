@php
    $s = $m->statut?->value;
    $joue = in_array($s, ['encours', 'termine'], true);
@endphp
<x-filament-panels::page>
    {{-- Tableau d'affichage --}}
    <section class="relative isolate overflow-hidden rounded-2xl bg-[#000A67] text-white" aria-label="Score">
        @if ($m->image)
            <img src="{{ asset('storage/'.$m->image) }}" alt="" class="absolute inset-0 -z-10 size-full object-cover opacity-30">
        @endif
        <div class="flex items-center justify-between px-5 pt-4 text-sm">
            <span class="font-semibold text-white/80">{{ $m->poule?->nom ?? $m->libelleTour() }}</span>
            <x-filament::badge :color="$m->statut?->getColor()">{{ $m->statut?->label() }}</x-filament::badge>
        </div>
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 py-6 sm:gap-8 sm:px-8">
            <p class="truncate text-right text-base font-bold sm:text-2xl">{{ $m->equipeDomicile?->nom ?? 'À définir' }}</p>
            <p class="ms-score text-center text-5xl leading-none text-[#FEF503] sm:text-6xl" aria-live="polite">
                @if ($joue){{ (int) $m->score_domicile }}<span class="mx-1 text-white/40">-</span>{{ (int) $m->score_exterieur }}@else<span class="text-4xl sm:text-6xl">VS</span>@endif
            </p>
            <p class="truncate text-base font-bold sm:text-2xl">{{ $m->equipeExterieur?->nom ?? 'À définir' }}</p>
        </div>
        @if ($m->texteTirsAuBut())
            <p class="-mt-3 pb-4 text-center text-sm font-semibold text-[#FEF503]">Fin du match · {{ $m->texteTirsAuBut() }}</p>
        @elseif ($s === 'encours' && $m->exigeVainqueur() && $m->estNul())
            <p class="-mt-3 pb-4 text-center text-xs text-white/70">Match à élimination directe : en cas de nul à la fin, les tirs au but seront demandés.</p>
        @endif
        @if ($s === 'planifie')
            <p class="border-t border-white/10 px-5 py-3 text-center text-sm text-white/80">Appuyez sur « Démarrer » au coup d’envoi, puis notez les buts et cartons en touchant le joueur.</p>
        @endif
    </section>

    @if ($validee)
        <div class="rounded-xl bg-success-50 px-4 py-3 text-sm text-success-800 ring-1 ring-success-600/20 dark:bg-success-400/10 dark:text-success-300">
            Feuille validée le {{ $validee->validated_at->translatedFormat('j F Y à H\hi') }}@if ($validee->valide_par) par {{ \App\Models\User::find($validee->valide_par)?->name }}@endif.
            Toute correction demande un motif et reste tracée dans le journal.
        </div>
    @elseif ($operateur)
        <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-700 ring-1 ring-gray-950/5 dark:bg-white/5 dark:text-gray-300">
            @if ($operateur->id === auth()->id())
                Vous avez la main sur la feuille jusqu’à {{ $m->operateur_jusqua->format('H\hi') }} (prolongée à chaque saisie).
            @else
                <strong>{{ $operateur->name }}</strong> tient la feuille jusqu’à {{ $m->operateur_jusqua->format('H\hi') }} : vos saisies seront refusées tant que vous n’avez pas repris la main.
            @endif
        </div>
    @endif

    @if (empty($cotes))
        <x-filament::section>
            <p class="text-sm text-gray-500">Les deux équipes de ce match ne sont pas encore connues. Choisissez-les avec « Modifier ».</p>
        </x-filament::section>
    @endif

    <div class="grid gap-6 lg:grid-cols-2">
        @foreach ($cotes as $c)
            <x-filament::section :heading="$c['equipe']->nom" :description="$c['buts']->count().' but(s) · '.$c['cartons']->count().' carton(s)'">
                {{-- Faits de l'équipe --}}
                @if ($c['buts']->isNotEmpty() || $c['cartons']->isNotEmpty())
                    <ul class="mb-4 divide-y divide-gray-100 rounded-xl ring-1 ring-gray-950/5 dark:divide-white/5 dark:ring-white/10">
                        @foreach ($c['buts']->sortBy('minute') as $b)
                            <li class="flex items-center gap-3 px-3 py-2 text-sm">
                                <x-filament::badge color="success" size="sm">{{ ['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'CSC'][$b->type?->value ?? $b->type] ?? 'But' }}</x-filament::badge>
                                <span class="min-w-0 flex-1 truncate">{{ $b->joueur?->prenom }} {{ $b->joueur?->nom }}@if (($b->type?->value ?? $b->type) === 'csc') <span class="text-gray-500">(adversaire)</span>@endif</span>
                                <span class="w-10 text-right tabular-nums text-gray-500">{{ $b->minute !== null ? $b->minute.'’' : '' }}</span>
                                {{ ($this->retirerButAction)(['but' => $b->id]) }}
                            </li>
                        @endforeach
                        @foreach ($c['cartons']->sortBy('minute') as $k)
                            @php $t = $k->type?->value ?? $k->type; @endphp
                            <li class="flex items-center gap-3 px-3 py-2 text-sm">
                                <span class="inline-block h-4 w-3 rounded-sm {{ $t === 'jaune' ? 'bg-yellow-400' : 'bg-red-600' }}" aria-label="Carton {{ $t === 'jaune' ? 'jaune' : 'rouge' }}"></span>
                                <span class="min-w-0 flex-1 truncate">{{ $k->joueur?->prenom }} {{ $k->joueur?->nom }}@if ($k->raison) <span class="text-gray-500">· {{ $k->raison }}</span>@endif</span>
                                <span class="w-10 text-right tabular-nums text-gray-500">{{ $k->minute !== null ? $k->minute.'’' : '' }}</span>
                                {{ ($this->retirerCartonAction)(['carton' => $k->id]) }}
                            </li>
                        @endforeach
                    </ul>
                @endif

                {{-- Effectif : un geste par joueur --}}
                <ul class="divide-y divide-gray-100 dark:divide-white/5">
                    @forelse ($c['joueurs'] as $j)
                        @php $nb = $c['buts']->where('joueur_id', $j->id)->where(fn ($b) => ($b->type?->value ?? $b->type) !== 'csc')->count(); @endphp
                        <li class="flex min-h-12 items-center gap-3 py-1.5" wire:key="j-{{ $j->id }}">
                            <span class="w-7 shrink-0 text-center text-sm font-semibold tabular-nums text-gray-500">{{ $j->dorsard ?? '-' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm font-medium text-gray-950 dark:text-white">{{ $j->prenom }} {{ $j->nom }}
                                @if ($nb)<x-filament::badge size="sm" color="success" class="ml-1 inline-flex">{{ $nb }} but{{ $nb > 1 ? 's' : '' }}</x-filament::badge>@endif
                            </span>
                            <span class="flex shrink-0 gap-1.5">
                                {{ ($this->butAction)(['joueur' => $j->id]) }}
                                {{ ($this->cartonAction)(['joueur' => $j->id]) }}
                            </span>
                        </li>
                    @empty
                        <li class="py-4 text-sm text-gray-500">Aucun joueur dans cet effectif. Ajoutez-les depuis la fiche de l’équipe.</li>
                    @endforelse
                </ul>
            </x-filament::section>
        @endforeach
    </div>

    <x-filament::section heading="Journal du match" description="Chaque saisie, son auteur et son heure. Rien n’est effacé : une correction apparaît avec son motif." collapsible>
        @if ($journal->isEmpty())
            <p class="text-sm text-gray-500">Aucune saisie pour l’instant.</p>
        @else
            <ul class="divide-y divide-gray-100 text-sm dark:divide-white/5">
                @foreach ($journal as $e)
                    <li class="flex flex-wrap items-baseline gap-x-3 gap-y-0.5 py-2">
                        <span class="w-14 shrink-0 tabular-nums text-gray-500">{{ $e->created_at->format('H:i:s') }}</span>
                        <x-filament::badge size="sm" :color="$e->type === 'correction' ? 'danger' : ($e->type === 'validation' ? 'success' : 'gray')">{{ $e->libelle() }}</x-filament::badge>
                        <span class="min-w-0 flex-1">
                            @if ($e->minute !== null){{ $e->minute }}’ · @endif
                            @if ($e->joueur){{ $e->joueur->prenom }} {{ $e->joueur->nom }}@endif
                            @if ($e->joueurEntrant) → {{ $e->joueurEntrant->prenom }} {{ $e->joueurEntrant->nom }}@endif
                            @if ($e->equipe) <span class="text-gray-500">({{ $e->equipe->nom }})</span>@endif
                            @if ($e->details) · {{ $e->details }}@endif
                            @if ($e->motif) · <em>motif : {{ $e->motif }}</em>@endif
                        </span>
                        <span class="text-xs text-gray-500">{{ $e->auteur?->name ?? 'Système' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </x-filament::section>
</x-filament-panels::page>
