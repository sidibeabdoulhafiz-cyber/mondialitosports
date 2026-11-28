<div class="p-4 md:p-6 space-y-6">

    {{-- BOUTONs en haut --}}
    <div class="flex flex-col md:flex-row justify-between gap-2">
        <flux:button variant="ghost" icon="arrow-left" wire:navigate href="{{ route('admin.matchs.index') }}">
            Retour aux matchs
        </flux:button>

        <div class="text-center">
            <flux:heading>FEUILLE DE MATCH-{{ $fixture->num_match }}</flux:heading>
            <p class="text-sm font-bold text-zinc-800 dark:text-white">
                {{ $fixture->phase?->nom ?? '—' }}-{{ $fixture->date_planifie?->format('d/m/Y') ?? '—' }}
            </p>
        </div>
        <flux:button variant="ghost" icon="printer" wire:navigate href="{{ route('admin.matchs.index') }}">
            Imprimer la feuille
        </flux:button>
    </div>


    {{-- SCORE HEADER --}}
    <div class="rounded-2xl overflow-hidden shadow border border-zinc-200 dark:border-zinc-700">
        <div class="h-16" style="background-color: #ffffff;"></div>
        <div class="px-6 py-4 bg-white dark:bg-zinc-900">

            {{-- Score + infos --}}
            <div class="flex flex-col md:flex-row items-center justify-center gap-6 -mt-8">

                {{-- Domicile --}}
                <div class="flex-1 text-center md:text-right">
                    <div class="w-14 h-14 rounded-xl mx-auto md:ml-auto md:mr-0 mb-2 flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <span class="font-black text-base" style="color: #000A67;">
                            {{ strtoupper(substr($fixture->equipeDomicile?->nom ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <p class="font-black text-lg text-zinc-800 dark:text-white">
                        {{ $fixture->equipeDomicile?->nom ?? '?' }}
                    </p>
                    <p class="text-xs text-zinc-400">Domicile</p>
                </div>

                {{-- Score --}}
                <div class="flex items-center gap-3 px-8 py-4 rounded-2xl" style="background-color: #000A67;">
                    <span class="text-5xl font-black text-white">
                        {{ $fixture->score_domicile ?? '0' }}
                    </span>
                    <span class="text-2xl font-black" style="color: #FEF503;">:</span>
                    <span class="text-5xl font-black text-white">
                        {{ $fixture->score_exterieur ?? '0' }}
                    </span>
                </div>

                {{-- Extérieur --}}
                <div class="flex-1 text-center md:text-left">
                    <div class="w-14 h-14 rounded-xl mx-auto md:mr-auto md:ml-0 mb-2 flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <span class="font-black text-base" style="color: #000A67;">
                            {{ strtoupper(substr($fixture->equipeExterieur?->nom ?? '?', 0, 2)) }}
                        </span>
                    </div>
                    <p class="font-black text-lg text-zinc-800 dark:text-white">
                        {{ $fixture->equipeExterieur?->nom ?? '?' }}
                    </p>
                    <p class="text-xs text-zinc-400">Extérieur</p>
                </div>
            </div>

            {{-- Infos rapides --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mt-6">
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white">
                        {{ $fixture->date_planifie?->format('d/m/Y') ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Date</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white">
                        {{ $fixture->date_planifie?->format('H:i') ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Heure</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-sm font-bold text-zinc-800 dark:text-white truncate">
                        {{ $fixture->terrain ?? '—' }}
                    </p>
                    <p class="text-xs text-zinc-400 mt-1">Terrain</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <flux:badge
                        :color="match($fixture->statut->value ?? '') {
                                                                                                                                                'planifie' => 'zinc',
                                                                                                                                                 'encours'  => 'blue',
                                                                                                                                                'termine'  => 'green',
                                                                                                                                                'annule'   => 'red',
                                                                                                                                                default    => 'zinc'
                                                                                                                                             }">
                        {{ match ($fixture->statut->value ?? '') {
                            'planifie' => 'Planifié',
                            'encours' => 'En cours',
                            'termine' => 'Terminé',
                            'annule' => 'Annulé',
                            default => '—',
                        } }}
                    </flux:badge>
                    <p class="text-xs text-zinc-400 mt-1">Statut</p>
                </div>
            </div>
        </div>
    </div>

    {{-- LAYOUT 2 COLONNES --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        {{-- ═══════════════ DOMICILE ═══════════════ --}}
        <flux:card class="p-4 space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-black uppercase text-xs" style="color: #000A67;">
                    {{ $fixture->equipeDomicile?->nom ?? '?' }}
                </flux:heading>
                <div class="flex gap-2">
                    <flux:button size="sm" icon="trophy" wire:click="ouvrirModalBut('but', 'domicile')"
                        style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                        Ajouter But
                    </flux:button>
                    <flux:button size="sm" icon="rectangle-stack" variant="ghost"
                        wire:click="ouvrirModalCarton('carton', 'domicile')">
                        Attribuer Carton
                    </flux:button>
                </div>
            </div>

            {{-- Liste joueurs domicile --}}
            <div class="space-y-1">
                @foreach ($joueursDomicile as $joueur)
                    <div
                        class="flex items-center gap-2 p-2 rounded-lg hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                        <span
                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black flex-shrink-0"
                            style="background-color: #000A67; color: #FEF503;">
                            {{ $joueur->dorsard ?? '?' }}
                        </span>
                        <span class="text-sm font-medium text-zinc-800 dark:text-white flex-1">
                            {{ $joueur->prenom }} {{ $joueur->nom }}
                        </span>
                        <span class="text-xs text-zinc-400">
                            {{ $joueur->poste?->nom ?? '—' }}
                        </span>
                        {{-- Indicateurs buts/cartons --}}
                        @php
                            $butsJoueur = $fixture->buts->where('joueur_id', $joueur->id)->count();
                            $cartonsJoueur = $fixture->cartons->where('joueur_id', $joueur->id);
                        @endphp
                        @if ($butsJoueur > 0)
                            <span class="text-xs font-bold px-1.5 py-0.5 rounded-full"
                                style="background-color: #FEF503; color: #000A67;">
                                ⚽ {{ $butsJoueur }}
                            </span>
                        @endif
                        @foreach ($cartonsJoueur as $carton)
                            <span
                                class="w-4 h-5 rounded-sm inline-block {{ $carton->type->value === 'rouge' ? 'bg-red-500' : 'bg-yellow-400' }}"></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </flux:card>

        {{-- ═══════════════ EXTÉRIEUR ═══════════════ --}}
        <flux:card class="p-4 space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-black uppercase text-xs" style="color: #000A67;">
                    {{ $fixture->equipeExterieur?->nom ?? '?' }}
                </flux:heading>
                <div class="flex gap-2">
                    <flux:button size="sm" icon="trophy" wire:click="ouvrirModalBut('but', 'exterieur')"
                        style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                        Ajouter But
                    </flux:button>
                    <flux:button size="sm" icon="rectangle-stack" variant="ghost"
                        wire:click="ouvrirModalCarton('carton', 'exterieur')">
                        Attribuer Carton
                    </flux:button>
                </div>
            </div>

            {{-- Liste joueurs extérieur --}}
            <div class="space-y-1">
                @foreach ($joueursExterieur as $joueur)
                    <div
                        class="flex items-center gap-2 p-2 rounded-lg hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors cursor-pointer">
                        <span
                            class="w-7 h-7 rounded-full flex items-center justify-center text-xs font-black flex-shrink-0"
                            style="background-color: #000A67; color: #FEF503;">
                            {{ $joueur->dorsard ?? '?' }}
                        </span>
                        <span class="text-sm font-medium text-zinc-800 dark:text-white flex-1">
                            {{ $joueur->prenom }} {{ $joueur->nom }}
                        </span>
                        <span class="text-xs text-zinc-400">
                            {{ $joueur->poste?->nom ?? '—' }}
                        </span>
                        @php
                            $butsJoueur = $fixture->buts->where('joueur_id', $joueur->id)->count();
                            $cartonsJoueur = $fixture->cartons->where('joueur_id', $joueur->id);
                        @endphp
                        @if ($butsJoueur > 0)
                            <span class="text-xs font-bold px-1.5 py-0.5 rounded-full"
                                style="background-color: #FEF503; color: #000A67;">
                                ⚽ {{ $butsJoueur }}
                            </span>
                        @endif
                        @foreach ($cartonsJoueur as $carton)
                            <span
                                class="w-4 h-5 rounded-sm inline-block {{ $carton->type->value === 'rouge' ? 'bg-red-500' : 'bg-yellow-400' }}"></span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </flux:card>

    </div>

    {{-- LISTE DES BUTS MATCHS --}}
    @if ($fixture->buts->count() > 0)
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Timeline des buts
            </flux:heading>
            <div class="space-y-2">
                @foreach ($fixture->buts->sortBy('minute') as $but)
                    <div class="flex items-center gap-3">
                        @if ($but->equipe_id === $fixture->equipe_domicile_id)
                            {{-- But domicile → aligné à gauche --}}

                            <div class="flex-1 flex items-center justify-end gap-2">
                                <flux:button size="sm" icon="trash" variant="danger"
                                    wire:click="supprimerBut( {{ $but->id }})">
                                    Annuler
                                </flux:button>
                                <span class="text-sm font-semibold text-zinc-800 dark:text-white">
                                    {{ $but->joueur?->prenom }} {{ $but->joueur?->nom }}
                                </span>
                                <span class="text-xs px-1.5 py-0.5 rounded"
                                    style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                                    {{ match ($but->type->value) {
                                        'csc' => 'CSC',
                                        'penalty' => 'P',
                                        default => '⚽',
                                    } }}
                                </span>
                            </div>

                            <span
                                class="w-12 text-center text-xs font-black text-white px-2 py-1 rounded-full flex-shrink-0"
                                style="background-color: #000A67;">
                                {{ $but->minute }}'
                            </span>

                            <div class="flex-1"></div>
                        @else
                            {{-- But extérieur → aligné à droite --}}
                            <div class="flex-1"></div>
                            <span
                                class="w-12 text-center text-xs font-black text-white px-2 py-1 rounded-full flex-shrink-0"
                                style="background-color: #000A67;">
                                {{ $but->minute }}'
                            </span>
                            <div class="flex-1 flex items-center gap-2">
                                <span class="text-xs px-1.5 py-0.5 rounded"
                                    style="background-color: #FEF503; color: #000A67; font-weight: bold;">
                                    {{ match ($but->type->value) {
                                        'csc' => 'CSC',
                                        'penalty' => 'P',
                                        default => '⚽',
                                    } }}
                                </span>
                                <span class="text-sm font-semibold text-zinc-800 dark:text-white">
                                    {{ $but->joueur?->prenom }} {{ $but->joueur?->nom }}
                                </span>
                                <flux:button size="sm" icon="trash" variant="danger"
                                    wire:click="supprimerBut( {{ $but->id }})">
                                  
                                </flux:button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </flux:card>
    @endif

    {{-- CARTONS --}}
    @if ($fixture->cartons->count() > 0)
        <flux:card class="p-4 space-y-3">
            <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                Cartons
            </flux:heading>
            <div class="flex flex-wrap gap-3">
                @foreach ($fixture->cartons->sortBy('minute') as $carton)
                    <div class="flex items-center gap-2 p-2 rounded-lg bg-zinc-50 dark:bg-zinc-800">
                        <span
                            class="w-5 h-6 rounded-sm flex-shrink-0 {{ match ($carton->type->value) {
                                'rouge' => 'bg-red-500',
                                'jaune_rouge' => 'bg-orange-500',
                                default => 'bg-yellow-400',
                            } }}">
                            </span>
                            <div>
                                <p class="text-xs font-semibold text-zinc-800 dark:text-white">
                                    {{ $carton->joueur?->prenom }} {{ $carton->joueur?->nom }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                    {{ $carton->minute }}' · {{ $carton->joueur?->equipe?->nom }}
                                </p>
                            </div>
                            <flux:button size="sm" icon="trash" variant="danger"
                                    wire:click="supprimerCarton( {{ $carton->id }})">
                                </flux:button>
                    </div>
                @endforeach
            </div>
        </flux:card>
    @endif

    {{-- Modal but --}}
    <flux:modal name="modal-but" position="right" class="w-full md:w-96">
        <flux:card>
            <flux:heading>
                ⚽ Enregistrer un but —
                {{ $cote === 'domicile' ? $fixture->equipeDomicile?->nom : $fixture->equipeExterieur?->nom }}
            </flux:heading>

            {{-- <flux:input type="number" label="Equipe" disabled wire:model="equipeDomId" placeholder="ex: 45" min="1"
                max="120" /> --}}
            <flux:select label="Joueur" wire:model="butJoueurId">
                <option value="">-- Choisir --</option>
                @foreach ($cote === 'domicile' ? $joueursDomicile : $joueursExterieur as $joueur)
                    <option value="{{ $joueur->id }}">
                        #{{ $joueur->dorsard }} {{ $joueur->prenom }} {{ $joueur->nom }}
                    </option>
                @endforeach
            </flux:select>

            <flux:input type="number" label="Minute" wire:model="butMinute" placeholder="ex: 45" min="1"
                max="120" />

            <flux:select label="Type de but" wire:model="butType">
                <option value="normal">⚽ Normal</option>
                <option value="penalty">🎯 Penalty</option>
                <option value="csc">🔄 Contre son camp</option>
            </flux:select>

            <div class="flex gap-3 mt-3">
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-but').close()" class="flex-1">
                    Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="enregistrerBut" class="flex-1"
                    style="background-color: #000A67;">
                    Enregistrer
                </flux:button>
            </div>
        </flux:card>
    </flux:modal>

    {{-- modal carton  --}}
    <flux:modal name="modal-carton" position="right" class="w-full md:w-96">
        <flux:card>
            <flux:heading>
                🟨 Enregistrer un carton —
                {{ $cote === 'domicile' ? $fixture->equipeDomicile?->nom : $fixture->equipeExterieur?->nom }}
            </flux:heading>

            <flux:select label="Joueur" wire:model="cartonJoueurId">
                <option value="">-- Choisir --</option>
                @foreach ($cote === 'domicile' ? $joueursDomicile : $joueursExterieur as $joueur)
                    <option value="{{ $joueur->id }}">
                        #{{ $joueur->dorsard }} {{ $joueur->prenom }} {{ $joueur->nom }}
                    </option>
                @endforeach
            </flux:select>

            <flux:input type="number" label="Minute" wire:model="cartonMinute" placeholder="ex: 34" min="1"
                max="120" />

            <flux:select label="Type de carton" wire:model="cartonType">
                <option value="jaune">🟨 Jaune</option>
                <option value="rouge">🟥 Rouge</option>
                <option value="jaune_rouge">🟧 Jaune-Rouge</option>
            </flux:select>

            <flux:input label="Raison (optionnel)" wire:model="cartonRaison" placeholder="ex: Faute grossière" />

            <div class="flex gap-3">
                <flux:button variant="ghost" x-on:click="$flux.modal('modal-carton').close()" class="flex-1">
                    Annuler
                </flux:button>
                <flux:button variant="primary" wire:click="enregistrerCarton" class="flex-1"
                    style="background-color: #000A67;">
                    Enregistrer
                </flux:button>
            </div>
        </flux:card>
    </flux:modal>

</div>
