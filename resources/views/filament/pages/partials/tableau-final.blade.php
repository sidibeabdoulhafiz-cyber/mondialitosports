{{--
    Phase finale d'une édition passée, dessinée comme un vrai tableau : une colonne par tour, une carte par match
    (scores, tirs au but, vainqueur à cocher si le score est inconnu, date), puis la carte du champion.
    Variables : $ko (type => matchs), $gagnants (fixture_id => equipe_id), $equipes (id => nom), $t.
--}}
@php
    $tours = collect(\App\Filament\Pages\TournoisPasses::TOURS)->except('troisieme_place');
    $avecMatchs = $tours->filter(fn ($n, $type) => $ko[$type]->isNotEmpty())->keys()->all();
    $vides = $tours->keys()->diff($avecMatchs)->values()->all();
    $petit = 'rounded-md border-0 bg-white px-1.5 py-1 text-xs text-gray-700 ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-gray-200 dark:ring-white/20';
    $chiffre = 'w-11 rounded-lg border-0 bg-white py-1.5 text-center text-base font-bold tabular-nums text-gray-950 ring-1 ring-gray-950/10 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-white dark:ring-white/20';
    $tab = 'w-9 rounded-md border-0 bg-gray-50 py-1 text-center text-xs tabular-nums text-gray-600 ring-1 ring-gray-950/5 focus:ring-2 focus:ring-primary-600 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10';
    $champion = $t->champion?->nom;
@endphp

<div x-data="{ ouverts: @js($avecMatchs ?: ['quart_finale', 'demi_finale', 'finale']), ajout: null }" class="space-y-4">
    {{-- Tours sans match : on les ajoute d'un clic (barrages, huitièmes…) --}}
    <div class="flex flex-wrap items-center gap-2" x-show="@js($vides).some(v => ! ouverts.includes(v))">
        <span class="text-xs font-medium text-gray-500">Ajouter un tour :</span>
        @foreach ($vides as $type)
            <button type="button" x-show="! ouverts.includes('{{ $type }}')" x-on:click="ouverts.push('{{ $type }}'); ajout = '{{ $type }}'"
                class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-xs font-semibold text-primary-600 ring-1 ring-primary-600/30 hover:bg-primary-50 dark:bg-white/5">
                <x-filament::icon icon="heroicon-m-plus" class="size-3.5" /> {{ $tours[$type] }}
            </button>
        @endforeach
    </div>

    <div class="-mx-2 overflow-x-auto px-2 pb-3">
        <div class="flex min-w-max items-stretch gap-5">
            @foreach ($tours as $type => $nom)
                @php $liste = $ko[$type]; @endphp
                <section x-show="ouverts.includes('{{ $type }}')" x-cloak class="flex w-64 flex-col" wire:key="col-{{ $type }}">
                    <header class="mb-3 flex items-center justify-between">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">{{ $nom }}</h3>
                        <span class="rounded-full bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $liste->count() }}</span>
                    </header>
                    <div class="flex flex-1 flex-col justify-around gap-4">
                        @foreach ($liste as $i => $f)
                            @php
                                $cle = 'f'.$f->id;
                                $g = $gagnants[$f->id] ?? null;
                                $joue = $f->score_domicile !== null && $f->score_exterieur !== null;
                                $libelle = \App\Services\TableauPersonnalise::libelleMatch($liste->count(), $i + 1);
                            @endphp
                            <form wire:submit="enregistrer('{{ $cle }}')" wire:key="carte-{{ $f->id }}"
                                @class(['overflow-hidden rounded-2xl bg-white shadow-sm ring-1 dark:bg-gray-900',
                                    'ring-amber-300 dark:ring-amber-500/40' => $type === 'finale',
                                    'ring-gray-950/5 dark:ring-white/10' => $type !== 'finale'])>
                                <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/80 px-3 py-1.5 dark:border-white/5 dark:bg-white/5">
                                    <span class="text-[11px] font-bold uppercase tracking-wide text-primary-600">{{ $libelle }}</span>
                                    <span class="text-[11px] text-gray-500">
                                        @if ($f->date_planifie){{ $f->date_planifie->translatedFormat('j M') }}@if ($f->date_planifie->format('H:i') !== '00:00') · {{ $f->date_planifie->format('H\hi') }}@endif
                                        @else<span class="italic">date inconnue</span>@endif
                                    </span>
                                </div>
                                @foreach ([['eq' => $f->equipeDomicile, 's' => 'sd', 't' => 'td'], ['eq' => $f->equipeExterieur, 's' => 'se', 't' => 'te']] as $ligne)
                                    @php $gagne = $g && (int) $g === (int) $ligne['eq']?->id; @endphp
                                    <div @class(['flex items-center gap-2 px-3 py-2', 'border-b border-gray-100 dark:border-white/5' => $loop->first,
                                        'bg-success-50 dark:bg-success-500/10' => $gagne])>
                                        <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2" title="Vainqueur (si le score est inconnu)">
                                            <input type="radio" value="{{ $ligne['eq']?->id }}" wire:model="saisie.{{ $cle }}.g" class="peer sr-only">
                                            <span class="grid size-5 shrink-0 place-items-center rounded-full ring-1 ring-gray-300 peer-checked:bg-success-600 peer-checked:ring-success-600 dark:ring-white/20">
                                                <x-filament::icon icon="heroicon-m-check" class="size-3.5 text-white" />
                                            </span>
                                            <span @class(['truncate text-sm', 'font-bold text-gray-950 dark:text-white' => $gagne || ! $g, 'text-gray-400 line-through decoration-gray-300' => $g && ! $gagne])>{{ $ligne['eq']?->nom }}</span>
                                        </label>
                                        <input type="number" min="0" placeholder="tab" wire:model="saisie.{{ $cle }}.{{ $ligne['t'] }}" class="{{ $tab }}" aria-label="Tirs au but {{ $ligne['eq']?->nom }}">
                                        <input type="number" min="0" inputmode="numeric" placeholder="–" wire:model="saisie.{{ $cle }}.{{ $ligne['s'] }}" class="{{ $chiffre }}" aria-label="Buts {{ $ligne['eq']?->nom }}">
                                    </div>
                                @endforeach
                                <div class="flex flex-wrap items-center gap-1.5 border-t border-gray-100 px-3 py-2 dark:border-white/5">
                                    <input type="date" wire:model="saisie.{{ $cle }}.jour" class="{{ $petit }} w-[7.5rem]" aria-label="Date">
                                    <input type="time" wire:model="saisie.{{ $cle }}.heure" class="{{ $petit }} w-24" aria-label="Heure">
                                    <span class="ms-auto flex items-center">
                                        {{ ($this->evenementsAction)(['match' => $f->id]) }}
                                        {{ ($this->supprimerMatchAction)(['match' => $f->id]) }}
                                        <x-filament::icon-button type="submit" icon="heroicon-m-check" color="success" label="Enregistrer" />
                                    </span>
                                </div>
                                @if (! $joue && ! $g)
                                    <p class="bg-warning-50 px-3 py-1 text-[11px] text-warning-700 dark:bg-warning-500/10 dark:text-warning-400">Score inconnu : cochez le vainqueur.</p>
                                @elseif ($f->buts_count)
                                    <p class="px-3 pb-2 text-[11px] text-gray-500">{{ $f->buts_count }} but(s) avec buteur</p>
                                @endif
                            </form>
                        @endforeach
                    </div>

                    {{-- Ajouter un match à ce tour (sous la colonne, pour garder l'alignement du tableau) --}}
                    <div class="mt-4">
                            <button type="button" x-show="ajout !== '{{ $type }}'" x-on:click="ajout = '{{ $type }}'"
                                class="flex w-full items-center justify-center gap-1 rounded-2xl border-2 border-dashed border-gray-200 py-3 text-xs font-semibold text-gray-500 hover:border-primary-400 hover:text-primary-600 dark:border-white/10">
                                <x-filament::icon icon="heroicon-m-plus" class="size-4" /> Ajouter un match
                            </button>
                            <form x-show="ajout === '{{ $type }}'" x-cloak wire:submit="ajouterKo('{{ $type }}')" class="space-y-2 rounded-2xl bg-primary-50/60 p-3 ring-1 ring-primary-600/20 dark:bg-primary-500/10">
                                @foreach ([['a', 'sd', 'td', 'Équipe 1'], ['b', 'se', 'te', 'Équipe 2']] as [$e, $s, $tb, $place])
                                    <div class="flex items-center gap-2">
                                        <select wire:model="nouveauKo.{{ $type }}.{{ $e }}" class="{{ $petit }} min-w-0 flex-1 py-1.5 text-sm">
                                            <option value="">{{ $place }}…</option>
                                            @foreach ($equipes as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach
                                        </select>
                                        <input type="number" min="0" placeholder="tab" wire:model="nouveauKo.{{ $type }}.{{ $tb }}" class="{{ $tab }}" aria-label="Tirs au but {{ $place }}">
                                        <input type="number" min="0" placeholder="–" wire:model="nouveauKo.{{ $type }}.{{ $s }}" class="{{ $chiffre }}" aria-label="Buts {{ $place }}">
                                    </div>
                                @endforeach
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <input type="date" wire:model="nouveauKo.{{ $type }}.jour" class="{{ $petit }} w-32" aria-label="Date">
                                    <input type="time" wire:model="nouveauKo.{{ $type }}.heure" class="{{ $petit }} w-24" aria-label="Heure">
                                    <span class="ms-auto flex gap-1">
                                        <x-filament::button type="button" color="gray" size="xs" x-on:click="ajout = null">Annuler</x-filament::button>
                                        <x-filament::button type="submit" size="xs" icon="heroicon-m-plus">Ajouter</x-filament::button>
                                    </span>
                                </div>
                            </form>
                    </div>
                </section>
            @endforeach

            {{-- Champion --}}
            <section class="flex w-48 flex-col">
                <header class="mb-3"><h3 class="text-xs font-bold uppercase tracking-wider text-gray-500">Champion</h3></header>
                <div class="flex flex-1 items-center">
                    @if ($champion)
                        <div class="w-full rounded-2xl bg-gradient-to-br from-amber-100 via-amber-200 to-amber-400 p-5 text-center shadow-lg ring-1 ring-amber-300">
                            <x-filament::icon icon="heroicon-s-trophy" class="mx-auto size-10 text-amber-700" />
                            <p class="mt-2 text-[11px] font-bold uppercase tracking-widest text-amber-800">Champion</p>
                            <p class="mt-1 text-xl font-extrabold text-gray-950">{{ $champion }}</p>
                        </div>
                    @else
                        <div class="w-full rounded-2xl border-2 border-dashed border-gray-200 p-5 text-center text-xs text-gray-500 dark:border-white/10">
                            <x-filament::icon icon="heroicon-o-trophy" class="mx-auto mb-2 size-8 text-gray-300" />
                            Le vainqueur de la finale sera le champion.
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>

    {{-- Match pour la 3e place, à part --}}
    @php $petiteFinale = $ko['troisieme_place']; @endphp
    <div class="rounded-2xl bg-gray-50 p-4 ring-1 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10">
        <h3 class="mb-2 text-xs font-bold uppercase tracking-wider text-gray-500">Match pour la 3e place <span class="font-normal normal-case">(facultatif)</span></h3>
        @if ($petiteFinale->isNotEmpty())
            @include('filament.pages.partials.lignes-matchs', ['lignes' => $petiteFinale->map(fn ($f) => ['a' => $f->equipeDomicile, 'b' => $f->equipeExterieur, 'match' => $f, 'cle' => 'f'.$f->id])])
        @else
            <form wire:submit="ajouterKo('troisieme_place')" class="flex flex-wrap items-center gap-2">
                <select wire:model="nouveauKo.troisieme_place.a" class="{{ $petit }} min-w-40 py-1.5 text-sm"><option value="">Équipe 1…</option>@foreach ($equipes as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                <input type="number" min="0" placeholder="–" wire:model="nouveauKo.troisieme_place.sd" class="{{ $chiffre }}" aria-label="Buts équipe 1">
                <span class="text-gray-400">-</span>
                <input type="number" min="0" placeholder="–" wire:model="nouveauKo.troisieme_place.se" class="{{ $chiffre }}" aria-label="Buts équipe 2">
                <select wire:model="nouveauKo.troisieme_place.b" class="{{ $petit }} min-w-40 py-1.5 text-sm"><option value="">Équipe 2…</option>@foreach ($equipes as $id => $n)<option value="{{ $id }}">{{ $n }}</option>@endforeach</select>
                <x-filament::button type="submit" size="xs" icon="heroicon-m-plus">Ajouter</x-filament::button>
            </form>
        @endif
    </div>
</div>
