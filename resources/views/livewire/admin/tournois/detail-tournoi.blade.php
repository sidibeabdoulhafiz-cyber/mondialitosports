<div class="p-6 space-y-6">

    {{-- ── EN-TÊTE TOURNOI ─────────────────────────────────────── --}}
    <div class="flex items-center justify-between mb-4">

        <!-- 🔙 Bouton retour -->
        <flux:button variant="ghost" icon="arrow-left" href="{{ route('admin.tournois.index') }}">
            Retour
        </flux:button>

        <!-- 🏷️ Titre -->
        <div class="text-right">
            <flux:heading size="lg" class="font-bold">
                Détail du tournoi
            </flux:heading>

            <flux:text class="text-sm text-zinc-400">
                Gestion complète du tournoi
            </flux:text>
        </div>

    </div>
    <div class="rounded-xl border border-zinc-200 dark:border-zinc-700
                bg-white dark:bg-zinc-900 p-6">
        <div class="flex items-start justify-between gap-4">

            <div class="flex items-center gap-4">
                {{-- Logo --}}
                <div
                    class="w-16 h-16 rounded-xl bg-blue-800 dark:bg-orange-500/20
                            flex items-center justify-center overflow-hidden flex-shrink-0">
                    @if ($tournoi->logo)
                        <img src="{{ asset('storage/' . $tournoi->logo) }}" class="w-full h-full object-cover">
                    @else
                        <flux:icon name="trophy" class="w-8 h-8 text-white" />
                    @endif
                </div>

                {{-- Infos --}}
                <div>
                    <flux:heading size="xl" class="font-bold">
                        {{ $tournoi->nom }}
                    </flux:heading>
                    <flux:text class="text-zinc-400 text-sm mt-1">
                        {{ $tournoi->typeTournoi?->nom ?? '—' }}
                        · {{ $tournoi->ville?->nom ?? '—' }}
                        · {{ $tournoi->date_debut?->format('d/m/Y') }}
                        → {{ $tournoi->date_fin?->format('d/m/Y') }}
                    </flux:text>

                    <div class="mt-2">
                        <flux:badge
                            :color="match($tournoi->statut->value ?? '') {
                             'brouillon' => 'zinc',
                             'ouvert'    => 'green',
                             'en_cours'  => 'blue',
                             'termine'   => 'red',
                             default     => 'zinc'
                            }"> 
                            {{ $tournoi->statut_label }}
                        </flux:badge>
                    </div>
                </div>
            </div>

            {{-- Stats rapides --}}
            <div class="hidden md:flex items-center gap-6 text-center">
                <div>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">
                        {{ $equipes->count() }}
                    </p>
                    <flux:text class="text-xs text-zinc-400">
                        / {{ $tournoi->max_equipe }} équipes
                    </flux:text>
                </div>
                <div class="w-px h-10 bg-zinc-200 dark:bg-zinc-700"></div>
                <div>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">
                        {{ $fixtures->count() }}
                    </p>
                    <flux:text class="text-xs text-zinc-400">matchs</flux:text>
                </div>
                <div class="w-px h-10 bg-zinc-200 dark:bg-zinc-700"></div>
                <div>
                    <p class="text-2xl font-bold text-zinc-900 dark:text-white">
                        {{ number_format($tournoi->montant_inscription, 0, ',', ' ') }}
                    </p>
                    <flux:text class="text-xs text-zinc-400">FCFA / équipe</flux:text>
                </div>
            </div>

        </div>

        {{-- Description --}}
        @if ($tournoi->description)
            <flux:text
                class="text-sm text-zinc-500 dark:text-zinc-400 mt-4 border-t
                             border-zinc-100 dark:border-zinc-800 pt-4">
                {{ $tournoi->description }}
            </flux:text>
        @endif
    </div>

    {{-- ── ONGLETS ──────────────────────────────────────────────── --}}
    <div class="border-b border-zinc-200 dark:border-zinc-700">
        <div class="flex gap-1">
            @foreach ([
        'equipes' => ['label' => 'Équipes', 'icon' => 'users'],
        'phases' => ['label' => 'Phases', 'icon' => 'list-bullet'],
        'matchs' => ['label' => 'Matchs', 'icon' => 'calendar'],
        'classement' => ['label' => 'Classement', 'icon' => 'chart-bar'],
    ] as $cle => $config)
                <button wire:click="changerOnglet('{{ $cle }}')"
                    class="flex items-center gap-2 px-4 py-3 text-sm font-medium
                           border-b-2 transition-colors
                           {{ $ongletActif === $cle
                               ? 'border-blue-700 text-blue-700 dark:text-orange-400'
                               : 'border-transparent text-zinc-500 hover:text-zinc-700
                                                                                        dark:hover:text-zinc-300' }}">
                    <flux:icon name="{{ $config['icon'] }}" class="w-4 h-4" />
                    {{ $config['label'] }}
                </button>
            @endforeach
        </div>
    </div>

    {{-- ── CONTENU ONGLETS ──────────────────────────────────────── --}}

    {{-- ONGLET : ÉQUIPES --}}
    @if ($ongletActif === 'equipes')
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-bold">
                    Équipes inscrites
                </flux:heading>
                <flux:button size="sm" icon="plus">
                    Inscrire une équipe
                </flux:button>
            </div>

            <flux:card>
                <table class="w-full text-left">
                    <thead class="border-b border-zinc-200 dark:border-zinc-700">
                        <tr class="text-sm text-zinc-500">
                            <th class="py-3 px-3">Équipe</th>
                            <th class="py-3 px-3">Président</th>
                            <th class="py-3 px-3">Ville</th>
                            <th class="py-3 px-3">Poule</th>
                            <th class="py-3 px-3">Statut</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse($equipes as $equipe)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">
                                <td class="py-3 px-3">
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="w-8 h-8 bg-blue-100 dark:bg-orange-500/20
                                            rounded-lg flex items-center justify-center">
                                            <span class="text-blue-600 font-bold text-xs">
                                                {{ substr($equipe->nom, 0, 1) }}
                                            </span>
                                        </div>
                                        <span class="font-medium text-sm">{{ $equipe->nom }}</span>
                                    </div>
                                </td>
                                <td class="py-3 px-3 text-sm text-zinc-600 dark:text-zinc-300">
                                    {{ $equipe->userPresident?->name ?? '—' }}
                                </td>
                                <td class="py-3 px-3 text-sm text-zinc-600 dark:text-zinc-300">
                                    {{ $equipe->ville?->nom ?? '—' }}
                                </td>
                                <td class="py-3 px-3 text-sm text-zinc-600 dark:text-zinc-300">
                                    {{ $equipe->poule?->nom ?? '—' }}
                                </td>
                                <td class="py-3 px-3">
                                    <flux:badge
                                        :color="match($equipe->statut->value ?? '') {
                                                                                                                    'en_attente' => 'orange',
                                                                                                                    'approuve'   => 'green',
                                                                                                                    'rejete'     => 'red',
                                                                                                                    default      => 'zinc'
                                                                                                                }">
                                        {{ match ($equipe->statut->value ?? '') {
                                            'en_attente' => 'En attente',
                                            'approuve' => 'Approuvée',
                                            'rejete' => 'Rejetée',
                                            default => '—',
                                        } }}
                                    </flux:badge>
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        @if (($equipe->statut->value ?? '') === 'en_attente')
                                            <flux:button size="sm" variant="ghost" icon="check"
                                                wire:click="approuverEquipe({{ $equipe->id }})">
                                                Approuver
                                            </flux:button>
                                            <flux:button size="sm" variant="ghost" icon="x-mark"
                                                wire:click="rejeterEquipe({{ $equipe->id }})">
                                                Rejeter
                                            </flux:button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center">
                                    <flux:text class="text-zinc-400">
                                        Aucune équipe inscrite
                                    </flux:text>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </flux:card>
        </div>
    @endif

    {{-- ONGLET : PHASES --}}
    @if ($ongletActif === 'phases')
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-bold">Phases du tournoi</flux:heading>
                <flux:button size="sm" icon="plus">
                    Ajouter une phase
                </flux:button>
            </div>

            @forelse($phases as $phase)
                <flux:card class="p-4">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 bg-blue-100 dark:bg-blue-500/20 rounded-lg
                                flex items-center justify-center">
                                <span class="text-blue-600 font-bold text-sm">
                                    {{ $phase->ordre }}
                                </span>
                            </div>
                            <div>
                                <p class="font-semibold text-sm">{{ $phase->nom }}</p>
                                <flux:text class="text-xs text-zinc-400">
                                    {{ $phase->poules_count }} poule(s)
                                    · {{ $phase->type }}
                                </flux:text>
                            </div>
                        </div>
                        <flux:badge
                            :color="match($phase->statut->value ?? $phase->statut) {
                                                                                'en_attente' => 'zinc',
                                                                                'en_cours'   => 'blue',
                                                                                'termine'    => 'green',
                                                                                default      => 'zinc'
                                                                            }">
                            {{ match ($phase->statut->value ?? $phase->statut) {
                                'en_attente' => 'En attente',
                                'en_cours' => 'En cours',
                                'termine' => 'Terminée',
                                default => '—',
                            } }}
                        </flux:badge>
                    </div>
                </flux:card>
            @empty
                <flux:card class="p-8 text-center">
                    <flux:text class="text-zinc-400">Aucune phase créée</flux:text>
                </flux:card>
            @endforelse
        </div>
    @endif

    {{-- ONGLET : MATCHS --}}
    @if ($ongletActif === 'matchs')
        <div class="space-y-4">
            <div class="flex items-center justify-between">
                <flux:heading size="sm" class="font-bold">Matchs</flux:heading>
                <flux:button size="sm" icon="plus">
                    Planifier un match
                </flux:button>
            </div>

            <flux:card>
                <table class="w-full text-left">
                    <thead class="border-b border-zinc-200 dark:border-zinc-700">
                        <tr class="text-sm text-zinc-500">
                            <th class="py-3 px-3">Match</th>
                            <th class="py-3 px-3">Phase / Poule</th>
                            <th class="py-3 px-3">Date</th>
                            <th class="py-3 px-3">Score</th>
                            <th class="py-3 px-3">Statut</th>
                            <th class="py-3 px-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse($fixtures as $fixture)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors">
                                <td class="py-3 px-3">
                                    <p class="text-sm font-medium">
                                        {{ $fixture->equipeDomicile?->nom ?? '?' }}
                                        <span class="text-zinc-400 mx-1">vs</span>
                                        {{ $fixture->equipeExterieur?->nom ?? '?' }}
                                    </p>
                                </td>
                                <td class="py-3 px-3 text-sm text-zinc-500">
                                    {{ $fixture->phase?->nom ?? '—' }}
                                    @if ($fixture->poule)
                                        · {{ $fixture->poule->nom }}
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-sm text-zinc-500">
                                    {{ $fixture->date_planifie?->format('d/m/Y H:i') ?? '—' }}
                                </td>
                                <td class="py-3 px-3 text-sm font-bold">
                                    @if ($fixture->statut->value === 'termine')
                                        {{ $fixture->score_domicile }}
                                        <span class="text-zinc-400">-</span>
                                        {{ $fixture->score_exterieur }}
                                    @else
                                        <span class="text-zinc-400">— vs —</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3">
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
                                </td>
                                <td class="py-3 px-3 text-right">
                                    <flux:button size="sm" variant="ghost" icon="pencil-square">
                                        Saisir score
                                    </flux:button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center">
                                    <flux:text class="text-zinc-400">
                                        Aucun match planifié
                                    </flux:text>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </flux:card>
        </div>
    @endif

    {{-- ONGLET : CLASSEMENT --}}
    @if ($ongletActif === 'classement')
        <div class="space-y-6">
            <flux:heading size="sm" class="font-bold">Classements par poule</flux:heading>

            @forelse($classements as $pouleId => $lignes)
                <flux:card>
                    <div class="p-4 border-b border-zinc-200 dark:border-zinc-700">
                        <flux:heading size="sm" class="font-semibold">
                            {{ $lignes->first()->poule?->nom ?? 'Poule' }}
                        </flux:heading>
                    </div>
                    <table class="w-full text-left">
                        <thead class="border-b border-zinc-200 dark:border-zinc-700">
                            <tr class="text-xs text-zinc-500 uppercase">
                                <th class="py-2 px-3">Rang</th>
                                <th class="py-2 px-3">Équipe</th>
                                <th class="py-2 px-3 text-center">J</th>
                                <th class="py-2 px-3 text-center">G</th>
                                <th class="py-2 px-3 text-center">N</th>
                                <th class="py-2 px-3 text-center">D</th>
                                <th class="py-2 px-3 text-center">BP</th>
                                <th class="py-2 px-3 text-center">BC</th>
                                <th class="py-2 px-3 text-center">DB</th>
                                <th class="py-2 px-3 text-center font-bold">Pts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($lignes as $ligne)
                                <tr
                                    class="hover:bg-zinc-50 dark:hover:bg-zinc-800 transition-colors
                               {{ $ligne->rang <= 2 ? 'border-l-2 border-green-500' : '' }}">
                                    <td class="py-2 px-3 text-sm font-bold text-zinc-600">
                                        {{ $ligne->rang }}
                                    </td>
                                    <td class="py-2 px-3 text-sm font-medium">
                                        {{ $ligne->equipe?->nom ?? '—' }}
                                    </td>
                                    <td class="py-2 px-3 text-sm text-center text-zinc-500">{{ $ligne->joue }}</td>
                                    <td class="py-2 px-3 text-sm text-center text-green-600">{{ $ligne->gagne }}</td>
                                    <td class="py-2 px-3 text-sm text-center text-zinc-500">{{ $ligne->nul }}</td>
                                    <td class="py-2 px-3 text-sm text-center text-red-500">{{ $ligne->defaite }}</td>
                                    <td class="py-2 px-3 text-sm text-center text-zinc-500">{{ $ligne->but_marque }}
                                    </td>
                                    <td class="py-2 px-3 text-sm text-center text-zinc-500">{{ $ligne->but_encaisse }}
                                    </td>
                                    <td class="py-2 px-3 text-sm text-center text-zinc-500">
                                        {{ $ligne->difference_but }}</td>
                                    <td class="py-2 px-3 text-sm text-center font-bold text-orange-500">
                                        {{ $ligne->points }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </flux:card>
            @empty
                <flux:card class="p-8 text-center">
                    <flux:text class="text-zinc-400">
                        Aucun classement disponible
                    </flux:text>
                </flux:card>
            @endforelse
        </div>
    @endif

</div>
