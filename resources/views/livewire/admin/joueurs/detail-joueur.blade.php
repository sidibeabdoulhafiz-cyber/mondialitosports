<div class="p-6 space-y-6">

    {{-- HEADER NAV --}}
    <div class="flex items-center justify-between">
        <flux:button variant="ghost" icon="arrow-left" href="{{ route('admin.joueurs.index') }}">
            Retour à la liste
        </flux:button>
        <div class="text-right">
            <flux:heading size="lg" class="font-bold">Détail du joueur</flux:heading>
            <flux:text class="text-sm text-zinc-400">Gestion complète du joueur</flux:text>
        </div>
    </div>

    {{-- HEADER JOUEUR --}}
    <div class="rounded-2xl overflow-hidden shadow border border-zinc-200 dark:border-zinc-700">
        <div class="h-24" style="background-color: #000A67;"></div>
        <div class="px-6 pb-6 bg-white dark:bg-zinc-900">
            <div class="flex flex-col md:flex-row md:items-end gap-4 -mt-16">

                {{-- Photo --}}
                @if ($joueurConcerne->photo)
                    <img src="{{ asset('storage/' . $joueurConcerne->photo) }}"
                        class="w-32 h-32 rounded-full object-cover ring-4 ring-white dark:ring-zinc-900 shadow-lg">
                @else
                    <div class="w-32 h-32 rounded-full ring-4 ring-white dark:ring-zinc-900 shadow-lg flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <span class="text-3xl font-black" style="color: #000A67;">
                            {{ strtoupper(substr($joueurConcerne->prenom, 0, 1)) }}{{ strtoupper(substr($joueurConcerne->nom, 0, 1)) }}
                        </span>
                    </div>
                @endif

                {{-- Infos --}}
                <div class="flex-1 pb-1">
                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                        <div>
                            <h1 class="text-xl font-black text-zinc-800 dark:text-white">
                                {{ $joueurConcerne->prenom }} {{ strtoupper($joueurConcerne->nom) }}
                            </h1>
                            <p class="text-sm text-zinc-400">
                                {{ $joueurConcerne->poste?->nom ?? '—' }}
                                · N° {{ $joueurConcerne->dorsard ?? '—' }}
                                · {{ $joueurConcerne->equipe?->nom ?? '—' }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <flux:badge :color="$joueurConcerne->est_actif ? 'green' : 'red'">
                                {{ $joueurConcerne->est_actif ? 'Actif' : 'Inactif' }}
                            </flux:badge>
                            <flux:button size="sm" icon="pencil" wire:click="ouvrirModalEdit({{$joueurConcerne->id}})">
                                Modifier
                            </flux:button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Stats --}}
            <div class="grid grid-cols-3 gap-3 mt-6">
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-orange-500">{{ $joueurConcerne->buts->count() }}</p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">Buts</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-yellow-500">
                        {{ $joueurConcerne->cartons->where('type', 'jaune')->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">C. Jaunes</p>
                </div>
                <div class="rounded-xl p-3 text-center bg-zinc-50 dark:bg-zinc-800">
                    <p class="text-2xl font-black text-red-500">
                        {{ $joueurConcerne->cartons->where('type', 'rouge')->count() }}
                    </p>
                    <p class="text-xs text-zinc-400 uppercase tracking-wider mt-1">C. Rouges</p>
                </div>
            </div>
        </div>
    </div>

    {{-- LAYOUT PRINCIPAL --}}
    <div class="flex flex-col md:flex-row gap-6">

        {{-- SIDEBAR GAUCHE --}}
        <div class="w-full md:w-72 space-y-4 flex-shrink-0">

            {{-- CARTE ÉQUIPE --}}
            <flux:card class="p-4 space-y-3">
                <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                    Équipe
                </flux:heading>
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center"
                        style="background-color: #FEF503;">
                        <flux:icon name="shield-check" class="w-5 h-5" style="color: #000A67;" />
                    </div>
                    <div>
                        <p class="font-semibold text-sm text-zinc-800 dark:text-white">
                            {{ $joueurConcerne->equipe?->nom ?? '—' }}
                        </p>
                        <p class="text-xs text-zinc-400">
                            {{ $joueurConcerne->equipe?->ville?->nom ?? '—' }}
                        </p>
                    </div>
                </div>
            </flux:card>

            {{-- CARTE INFOS PERSONNELLES --}}
            <flux:card class="p-4 space-y-3">
                <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                    Infos personnelles
                </flux:heading>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-400">Date de naissance</span>
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">
                            {{ $joueurConcerne->date_naissance?->format('d/m/Y') ?? '—' }}
                        </span>
                    </div>
                    <flux:separator />
                    <div class="flex justify-between">
                        <span class="text-zinc-400">Âge</span>
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">
                            {{ $joueurConcerne->date_naissance ? $joueurConcerne->date_naissance->age . ' ans' : '—' }}
                        </span>
                    </div>
                    <flux:separator />
                    <div class="flex justify-between">
                        <span class="text-zinc-400">Poids</span>
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">
                            {{ $joueurConcerne->poids ? $joueurConcerne->poids . ' kg' : '—' }}
                        </span>
                    </div>
                    <flux:separator />
                    <div class="flex justify-between">
                        <span class="text-zinc-400">Taille</span>
                        <span class="font-medium text-zinc-700 dark:text-zinc-200">
                            {{ $joueurConcerne->taille ? $joueurConcerne->taille . ' cm' : '—' }}
                        </span>
                    </div>
                </div>
            </flux:card>

        </div>

        {{-- CONTENU DROIT --}}
        <div class="flex-1 space-y-6">

            {{-- LICENCES --}}
            <flux:card class="p-4 space-y-4">
                <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                    Licences
                </flux:heading>
                @forelse ($joueurConcerne->licences as $licence)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-lg flex items-center justify-center"
                                style="background-color: #FEF503;">
                                <flux:icon name="identification" class="w-4 h-4" style="color: #000A67;" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                                    {{ $licence->numero ?? 'N/A' }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                    {{ $licence->created_at?->format('d/m/Y') }}
                                </p>
                            </div>
                        </div>
                        <flux:badge :color="$licence->est_valide ? 'green' : 'red'" size="sm">
                            {{ $licence->est_valide ? 'Valide' : 'Expirée' }}
                        </flux:badge>
                    </div>
                @empty
                    <div class="text-center py-6">
                        <flux:icon name="identification" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                        <flux:text class="text-zinc-400 text-sm">Aucune licence</flux:text>
                    </div>
                @endforelse
            </flux:card>

            {{-- HISTORIQUE BUTS --}}
            <flux:card class="p-4 space-y-4">
                <flux:heading size="sm" class="font-bold uppercase tracking-wider text-xs text-zinc-500">
                    Historique des buts
                </flux:heading>
                @forelse ($joueurConcerne->buts as $but)
                    <div class="flex items-center justify-between p-3 rounded-xl bg-zinc-50 dark:bg-zinc-800">
                        <div class="flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center"
                                style="background-color: #000A67;">
                                <flux:icon name="trophy" class="w-4 h-4 text-white" />
                            </div>
                            <div>
                                <p class="text-sm font-semibold text-zinc-800 dark:text-white">
                                    {{ $but->fixture?->num_match ?? 'Match inconnu' }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                    Minute {{ $but->minute ?? '—' }}
                                </p>
                                <p class="text-xs text-zinc-400">
                                   Tournoi édition: {{ $but->fixture->tournoi->nom }}
                                </p>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="text-center py-6">
                        <flux:icon name="trophy" class="w-10 h-10 text-zinc-300 mx-auto mb-2" />
                        <flux:text class="text-zinc-400 text-sm">Aucun but enregistré</flux:text>
                    </div>
                @endforelse
            </flux:card>

        </div>
    </div>
    {{-- include pour modal de modif et creation --}}
    <livewire:admin.joueurs.create-joueur />
</div>
