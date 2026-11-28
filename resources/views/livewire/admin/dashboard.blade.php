<div class="space-y-6">
    {{-- En-tête : le tournoi actif et son étape --}}
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:text>Bonjour {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</flux:text>
            <flux:heading size="xl" class="mt-0.5">
                {{ $tournoi?->nom ?? 'Aucun tournoi en cours' }}
            </flux:heading>
            @if ($tournoi)
                <flux:text class="mt-1">
                    {{ $tournoi->statut?->value === 'ouvert' ? 'Inscriptions ouvertes' : 'En cours' }}@if ($etape) — {{ $etape->nom }}@endif
                </flux:text>
            @endif
        </div>
        <div class="flex gap-2">
            @if ($tournoi)
                <flux:button :href="route('tournois.show', $tournoi)" target="_blank" icon-trailing="arrow-top-right-on-square">Voir côté public</flux:button>
            @endif
            <flux:button variant="primary" :href="route('admin.matchs.index')" wire:navigate icon="calendar-days">Matchs</flux:button>
        </div>
    </div>

    {{-- Chiffres réels --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Matchs joués', $stats['joues'], null],
            ['Matchs à jouer', $stats['restants'], null],
            ['Équipes validées', $stats['equipes'], null],
            ['Inscriptions à valider', $stats['enAttente'], $stats['enAttente'] ? 'text-blue-600 dark:text-blue-400' : null],
        ] as [$libelle, $valeur, $couleur])
            <flux:card class="p-4">
                <flux:text class="text-sm">{{ $libelle }}</flux:text>
                <p class="mt-1 text-3xl font-bold tabular-nums {{ $couleur ?? 'text-zinc-900 dark:text-white' }}">{{ $valeur }}</p>
            </flux:card>
        @endforeach
    </div>

    <div class="grid gap-6 xl:grid-cols-[1.4fr_1fr]">
        <div class="space-y-6">
            {{-- À faire en priorité --}}
            @if ($paiementsAVerifier->isNotEmpty())
                <flux:card class="border-blue-300 p-0 dark:border-blue-800">
                    <div class="flex items-center justify-between gap-3 border-b border-blue-200 bg-blue-50 px-4 py-3 dark:border-blue-900 dark:bg-blue-950/40">
                        <flux:heading>Paiements à vérifier</flux:heading>
                        <flux:button size="sm" :href="route('admin.paiements')" wire:navigate>Tout voir</flux:button>
                    </div>
                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($paiementsAVerifier as $p)
                            <li class="flex items-center gap-3 px-4 py-3 text-sm">
                                <span class="min-w-0 flex-1 truncate">{{ $p->payable?->libellePaiement() }}</span>
                                <span class="font-bold tabular-nums">{{ $p->montantFormate() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </flux:card>
            @endif
            @if ($aSaisir->isNotEmpty())
                <flux:card class="border-amber-300 p-0 dark:border-amber-700">
                    <div class="flex items-center justify-between gap-3 border-b border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-800 dark:bg-amber-950/40">
                        <flux:heading>Résultats à saisir</flux:heading>
                        <flux:badge color="amber" size="sm">{{ $aSaisir->count() }}</flux:badge>
                    </div>
                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($aSaisir as $m)
                            <li class="flex items-center gap-3 px-4 py-3">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $m->equipeDomicile?->nom ?? '?' }} – {{ $m->equipeExterieur?->nom ?? '?' }}</p>
                                    <flux:text class="text-xs">{{ $m->poule?->nom ?? $m->phase?->nom }} — prévu le {{ $m->date_planifie?->translatedFormat('j M à H:i') }}</flux:text>
                                </div>
                                <flux:button size="sm" variant="primary" :href="route('admin.match.feuille-match', $m->id)" wire:navigate>Saisir</flux:button>
                            </li>
                        @endforeach
                    </ul>
                </flux:card>
            @endif

            @if ($equipesEnAttente->isNotEmpty())
                <flux:card class="p-0">
                    <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                        <flux:heading>Inscriptions à valider</flux:heading>
                        <flux:link :href="route('admin.equipe.index')" wire:navigate class="text-sm">Toutes les équipes</flux:link>
                    </div>
                    <ul class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach ($equipesEnAttente as $e)
                            <li class="flex flex-wrap items-center gap-3 px-4 py-3" wire:key="att-{{ $e->id }}">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $e->nom }}</p>
                                    <flux:text class="text-xs">{{ $e->tournoi?->nom }}@if ($e->userPresident) — {{ $e->userPresident->name }}@endif</flux:text>
                                </div>
                                <div class="flex gap-2">
                                    <flux:button size="sm" variant="primary" wire:click="approuver({{ $e->id }})">Valider</flux:button>
                                    <flux:button size="sm" variant="ghost" wire:click="rejeter({{ $e->id }})" wire:confirm="Refuser l’inscription de {{ $e->nom }} ?">Refuser</flux:button>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </flux:card>
            @endif

            {{-- Programme des prochaines 48 h --}}
            <flux:card class="p-0">
                <div class="border-b border-zinc-100 px-4 py-3 dark:border-zinc-800"><flux:heading>Aujourd’hui et demain</flux:heading></div>
                @forelse ($prochains as $m)
                    <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800">
                        <div class="w-14 shrink-0 text-center">
                            <p class="text-sm font-bold tabular-nums text-zinc-900 dark:text-white">{{ $m->date_planifie?->format('H:i') }}</p>
                            <flux:text class="text-xs">{{ $m->date_planifie?->isToday() ? 'Auj.' : ucfirst((string) $m->date_planifie?->translatedFormat('D')) }}</flux:text>
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium text-zinc-900 dark:text-white">{{ $m->equipeDomicile?->nom ?? 'À déterminer' }} – {{ $m->equipeExterieur?->nom ?? 'À déterminer' }}</p>
                            <flux:text class="truncate text-xs">{{ $m->poule?->nom ?? $m->phase?->nom }}@if ($m->terrain) — {{ $m->terrain }}@endif</flux:text>
                        </div>
                        @if ($m->statut?->value === 'encours')
                            <flux:badge color="red" size="sm">En direct</flux:badge>
                        @elseif ($m->statut?->value === 'reporte')
                            <flux:badge color="amber" size="sm">Reporté</flux:badge>
                        @endif
                        <flux:button size="sm" variant="ghost" :href="route('admin.match.feuille-match', $m->id)" wire:navigate>Feuille</flux:button>
                    </div>
                @empty
                    <flux:text class="px-4 py-6">Aucun match programmé dans les 48 heures.</flux:text>
                @endforelse
            </flux:card>
        </div>

        <div class="space-y-6">
            <flux:card class="p-0">
                <div class="border-b border-zinc-100 px-4 py-3 dark:border-zinc-800"><flux:heading>Derniers résultats</flux:heading></div>
                @forelse ($resultats as $m)
                    <div class="flex items-center gap-3 border-b border-zinc-100 px-4 py-2.5 text-sm last:border-0 dark:border-zinc-800">
                        <span class="min-w-0 flex-1 truncate text-right">{{ $m->equipeDomicile?->nom }}</span>
                        <span class="rounded-md bg-[#000A67] px-2 py-0.5 font-bold tabular-nums text-[#FEF503]">{{ $m->score_domicile }} – {{ $m->score_exterieur }}</span>
                        <span class="min-w-0 flex-1 truncate">{{ $m->equipeExterieur?->nom }}</span>
                    </div>
                @empty
                    <flux:text class="px-4 py-6">Aucun résultat pour l’instant.</flux:text>
                @endforelse
            </flux:card>

            <flux:card>
                <div class="flex items-center justify-between gap-3">
                    <flux:heading>Site public</flux:heading>
                    <flux:button size="sm" :href="route('admin.actualites.index')" wire:navigate icon="plus">Article</flux:button>
                </div>
                <dl class="mt-3 grid grid-cols-3 gap-2 text-center">
                    <div class="rounded-lg bg-zinc-50 py-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Brouillons</dt><dd class="text-xl font-bold tabular-nums">{{ $brouillons }}</dd></div>
                    <div class="rounded-lg bg-zinc-50 py-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Annonces en ligne</dt><dd class="text-xl font-bold tabular-nums">{{ $annoncesEnLigne }}</dd></div>
                    <div class="rounded-lg bg-zinc-50 py-2 dark:bg-zinc-800"><dt class="text-xs text-zinc-500">Clics annonces</dt><dd class="text-xl font-bold tabular-nums">{{ $clicsAnnonces }}</dd></div>
                </dl>
                <ul class="mt-4 space-y-2">
                    @foreach ($actualites as $a)
                        <li class="flex items-center justify-between gap-3 text-sm">
                            <span class="truncate">{{ $a->titre }}</span>
                            @if ($a->est_publie)
                                <flux:badge color="green" size="sm">Publié</flux:badge>
                            @else
                                <flux:badge size="sm">Brouillon</flux:badge>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </flux:card>
        </div>
    </div>
</div>
