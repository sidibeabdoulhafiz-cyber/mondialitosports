@php
    $t = $tournoi;
    $s = $t->statut->value;
    $couleurs = ['brouillon' => 'zinc', 'ouvert' => 'green', 'en_cours' => 'blue', 'termine' => 'zinc'];
    $libelles = ['brouillon' => 'Brouillon', 'ouvert' => 'Inscriptions ouvertes', 'en_cours' => 'En cours', 'termine' => 'Terminé'];
    $q = ['tournoi' => $t->id];
    $statutMatch = ['planifie' => 'À jouer', 'encours' => 'En cours', 'termine' => 'Terminé', 'reporte' => 'Reporté', 'annule' => 'Annulé'];
@endphp
<div class="space-y-6">
    {{-- En-tête --}}
    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <div class="flex min-w-0 flex-1 items-start gap-4">
            @if ($t->logo)
                <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="size-16 shrink-0 rounded-2xl object-cover">
            @else
                <span class="grid size-16 shrink-0 place-items-center rounded-2xl bg-[#000A67] text-[#FEF503]"><flux:icon name="trophy" class="size-8" /></span>
            @endif
            <div class="min-w-0">
                <a href="{{ route('admin.tournois.index') }}" wire:navigate class="text-sm text-zinc-500 hover:text-zinc-800">Tous les tournois</a>
                <flux:heading size="xl" class="mt-0.5">{{ $t->nom }}</flux:heading>
                <div class="mt-1 flex flex-wrap items-center gap-2 text-sm text-zinc-500">
                    <flux:badge size="sm" :color="$couleurs[$s] ?? 'zinc'">{{ $libelles[$s] ?? $s }}</flux:badge>
                    @if ($t->mis_en_avant)<flux:badge size="sm" color="yellow" icon="star">Tournoi actif du site</flux:badge>@endif
                    <span>{{ $t->date_debut?->translatedFormat('j M') }} → {{ $t->date_fin?->translatedFormat('j M Y') }} · {{ $t->ville?->nom }}</span>
                </div>
                <p class="mt-1 text-sm text-zinc-500">Géré par Mondialito Sports — {{ $t->est_mondialito ? 'appartient à Mondialito Sports' : 'appartient à '.($t->organisateur ?: '—') }}@if ($t->parrain) · parrain : {{ $t->parrain }}@endif</p>
            </div>
        </div>
        <div class="flex shrink-0 flex-wrap gap-2">
            <flux:button icon="pencil" wire:click="modifier">Modifier</flux:button>
            @if ($s !== 'brouillon')
                <flux:button icon="arrow-top-right-on-square" :href="route('tournois.show', $t)" target="_blank">Voir sur le site</flux:button>
            @endif
            <flux:dropdown align="end">
                <flux:button icon="ellipsis-horizontal" aria-label="Autres actions" />
                <flux:menu>
                    @if ($s !== 'brouillon' && ! $t->mis_en_avant)<flux:menu.item icon="star" wire:click="mettreEnAvant">Mettre en avant sur le site</flux:menu.item>@endif
                    @if ($s === 'brouillon')<flux:menu.item icon="lock-open" wire:click="changerStatut('ouvert')">Ouvrir les inscriptions</flux:menu.item>@endif
                    @if (in_array($s, ['brouillon', 'ouvert'], true))<flux:menu.item icon="play" wire:click="changerStatut('en_cours')">Démarrer le tournoi</flux:menu.item>@endif
                    @if ($s === 'en_cours')<flux:menu.item icon="flag" wire:click="changerStatut('termine')" wire:confirm="Terminer le tournoi ?">Terminer le tournoi</flux:menu.item>@endif
                    @if ($s === 'termine')<flux:menu.item icon="arrow-uturn-left" wire:click="changerStatut('en_cours')">Rouvrir le tournoi</flux:menu.item>@endif
                    @if ($s === 'ouvert')<flux:menu.item icon="eye-slash" wire:click="changerStatut('brouillon')" wire:confirm="Repasser en brouillon ? Le tournoi disparaîtra du site.">Repasser en brouillon</flux:menu.item>@endif
                </flux:menu>
            </flux:dropdown>
        </div>
    </div>

    {{-- Onglets --}}
    <nav class="flex gap-1 overflow-x-auto border-b border-zinc-200 dark:border-zinc-700" aria-label="Rubriques du tournoi">
        @foreach (['apercu' => 'Vue d’ensemble', 'equipes' => 'Équipes', 'matchs' => 'Matchs', 'classement' => 'Classement'] as $cle => $libelle)
            <button type="button" wire:click="changerOnglet('{{ $cle }}')"
                class="-mb-px shrink-0 border-b-2 px-4 py-2.5 text-sm font-medium {{ $ongletActif === $cle ? 'border-[#0C00FF] text-[#0C00FF]' : 'border-transparent text-zinc-500 hover:text-zinc-800 dark:hover:text-zinc-200' }}"
                @if ($ongletActif === $cle) aria-current="page" @endif>
                {{ $libelle }}
                @if ($cle === 'equipes' && $c['en_attente'])<span class="ml-1 rounded-full bg-blue-100 px-1.5 text-xs text-blue-800">{{ $c['en_attente'] }}</span>@endif
            </button>
        @endforeach
    </nav>

    {{-- ── VUE D'ENSEMBLE ── --}}
    @if ($ongletActif === 'apercu')
        <section aria-labelledby="t-etapes">
            <h2 id="t-etapes" class="sr-only">Étapes du tournoi</h2>
            <ol class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                @foreach ($etapes as $i => $e)
                    @php [$lib, $cible] = $e['action'] ?? [null, null]; @endphp
                    <li class="flex flex-col rounded-xl p-4 ring-1 {{ $e['etat'] === 'en_cours' ? 'bg-white ring-2 ring-[#0C00FF] dark:bg-zinc-900' : ($e['etat'] === 'fait' ? 'bg-white ring-zinc-200 dark:bg-zinc-900 dark:ring-zinc-700' : 'bg-zinc-50 ring-zinc-200 dark:bg-zinc-900/50 dark:ring-zinc-800') }}">
                        <div class="flex items-center gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold {{ $e['etat'] === 'fait' ? 'bg-green-600 text-white' : ($e['etat'] === 'en_cours' ? 'bg-[#0C00FF] text-white' : 'bg-zinc-200 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300') }}">
                                @if ($e['etat'] === 'fait')<flux:icon name="check" variant="micro" />@else{{ $i + 1 }}@endif
                            </span>
                            <p class="font-semibold">{{ $e['titre'] }}</p>
                            @if ($e['etat'] === 'en_cours')<span class="ml-auto text-xs font-semibold text-[#0C00FF]">Étape actuelle</span>@endif
                        </div>
                        <p class="mt-2 text-sm text-zinc-500">{{ $e['detail'] }}</p>
                        @if ($lib)
                            <div class="mt-auto pt-3">
                                @if (str_starts_with($cible, 'statut:'))
                                    <flux:button size="sm" :variant="$e['etat'] === 'en_cours' ? 'primary' : 'outline'" wire:click="changerStatut('{{ substr($cible, 7) }}')">{{ $lib }}</flux:button>
                                @elseif (str_starts_with($cible, 'onglet:'))
                                    <flux:button size="sm" :variant="$e['etat'] === 'en_cours' ? 'primary' : 'outline'" wire:click="changerOnglet('{{ substr($cible, 7) }}')">{{ $lib }}</flux:button>
                                @else
                                    <flux:button size="sm" :variant="$e['etat'] === 'en_cours' ? 'primary' : 'outline'" :href="$cible" wire:navigate>{{ $lib }}</flux:button>
                                @endif
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </section>

        <div class="grid gap-4 lg:grid-cols-2">
            @if ($aSaisir->isNotEmpty())
                <flux:card class="p-0 lg:col-span-2">
                    <div class="flex items-center justify-between gap-3 border-b border-amber-200 bg-amber-50 px-4 py-3 dark:border-amber-500/20 dark:bg-amber-500/10">
                        <flux:heading>Résultats à saisir</flux:heading>
                        <flux:button size="sm" variant="ghost" :href="route('admin.matchs.index', $q + ['statut' => 'encours'])" wire:navigate>Tous les matchs</flux:button>
                    </div>
                    @foreach ($aSaisir as $f)
                        @include('livewire.admin.tournois.partials.ligne-match', ['f' => $f, 'bouton' => true])
                    @endforeach
                </flux:card>
            @endif

            <flux:card class="p-0">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                    <flux:heading>Prochains matchs</flux:heading>
                    <flux:button size="sm" variant="ghost" :href="route('admin.matchs.index', $q)" wire:navigate>Calendrier</flux:button>
                </div>
                @forelse ($prochains as $f)
                    @include('livewire.admin.tournois.partials.ligne-match', ['f' => $f, 'bouton' => false])
                @empty
                    <flux:text class="px-4 py-6 text-sm">Aucun match programmé.</flux:text>
                @endforelse
            </flux:card>

            <flux:card class="p-0">
                <div class="flex items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 dark:border-zinc-800">
                    <flux:heading>Inscriptions à valider</flux:heading>
                    <flux:button size="sm" variant="ghost" wire:click="changerOnglet('equipes')">Toutes les équipes</flux:button>
                </div>
                @forelse ($attente as $e)
                    @include('livewire.admin.tournois.partials.ligne-equipe-attente', ['e' => $e])
                @empty
                    <flux:text class="px-4 py-6 text-sm">Aucune inscription en attente.</flux:text>
                @endforelse
            </flux:card>
        </div>
    @endif

    {{-- ── ÉQUIPES ── --}}
    @if ($ongletActif === 'equipes')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:text>{{ $c['approuvees'] }} inscrite{{ $c['approuvees'] > 1 ? 's' : '' }} sur {{ $t->max_equipe }} places{{ $c['en_attente'] ? ' · '.$c['en_attente'].' à valider' : '' }}</flux:text>
            <div class="flex gap-2">
                <flux:button size="sm" icon="users" :href="route('admin.joueurs.index', $q)" wire:navigate>Joueurs</flux:button>
                <flux:button size="sm" icon="plus" :href="route('admin.equipe.index', $q + ['creer' => 1])" wire:navigate>Inscrire une équipe</flux:button>
            </div>
        </div>
        <flux:card class="p-0">
            @forelse ($equipes as $e)
                @php $p = $e->paiements->sortByDesc('id')->first(); @endphp
                <div class="flex flex-wrap items-center gap-3 border-b border-zinc-100 px-4 py-3 last:border-0 dark:border-zinc-800" wire:key="e-{{ $e->id }}">
                    <x-ms.equipe-logo :equipe="$e" taille="sm" />
                    <a href="{{ route('admin.equipe.detail', $e) }}" wire:navigate class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold hover:underline">{{ $e->nom }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ $e->userPresident?->name ?? 'Sans président' }} · {{ $e->ville?->nom ?? '—' }} · {{ $e->joueurs_count }} joueur{{ $e->joueurs_count > 1 ? 's' : '' }}@if ($e->poule) · {{ $e->poule->nom }}@endif</p>
                    </a>
                    @if ($p)
                        <flux:badge size="sm" :color="['valide' => 'green', 'en_verification' => 'blue', 'refuse' => 'amber'][$p->statut->value] ?? 'zinc'">Paiement : {{ mb_strtolower($p->statut->label()) }}</flux:badge>
                    @endif
                    @if ($e->statut->value === 'en_attente')
                        <div class="flex gap-1">
                            <flux:button size="sm" variant="primary" wire:click="decider({{ $e->id }}, 'approuve')"
                                :wire:confirm="$p && $p->statut->value !== 'valide' ? 'Le paiement n’est pas validé. Inscrire quand même cette équipe ?' : null">Inscrire</flux:button>
                            <flux:button size="sm" variant="ghost" wire:click="decider({{ $e->id }}, 'rejete')" wire:confirm="Refuser l’inscription de {{ $e->nom }} ?">Refuser</flux:button>
                        </div>
                    @else
                        <flux:badge size="sm" :color="$e->statut->value === 'approuve' ? 'green' : 'red'">{{ $e->statut->value === 'approuve' ? 'Inscrite' : 'Refusée' }}</flux:badge>
                    @endif
                </div>
            @empty
                <flux:text class="px-4 py-10 text-center">Aucune équipe pour le moment.</flux:text>
            @endforelse
        </flux:card>
    @endif

    {{-- ── MATCHS ── --}}
    @if ($ongletActif === 'matchs')
        <div class="flex flex-wrap items-center justify-between gap-3">
            <flux:text>{{ $c['joues_poule'] + $c['joues_finale'] }} match{{ ($c['joues_poule'] + $c['joues_finale']) > 1 ? 's' : '' }} joué{{ ($c['joues_poule'] + $c['joues_finale']) > 1 ? 's' : '' }} sur {{ $c['matchs_poule'] + $c['matchs_finale'] }}</flux:text>
            <flux:button size="sm" icon="pencil-square" :href="route('admin.matchs.index', $q)" wire:navigate>Gérer les matchs</flux:button>
        </div>
        @forelse ($parPhase as $phase => $matchs)
            <flux:card class="p-0">
                <div class="border-b border-zinc-100 px-4 py-3 dark:border-zinc-800"><flux:heading>{{ $phase }}</flux:heading></div>
                @foreach ($matchs as $f)
                    @include('livewire.admin.tournois.partials.ligne-match', ['f' => $f, 'bouton' => $f->statut->value !== 'termine'])
                @endforeach
            </flux:card>
        @empty
            <flux:card class="py-10 text-center">
                <flux:text>Aucun match. Créez les poules puis générez les matchs.</flux:text>
                <flux:button class="mt-3" size="sm" :href="route('admin.poule.index', $q)" wire:navigate>Ouvrir les poules</flux:button>
            </flux:card>
        @endforelse
    @endif

    {{-- ── CLASSEMENT ── --}}
    @if ($ongletActif === 'classement')
        <div class="grid gap-4 xl:grid-cols-2">
            @forelse ($classements as $lignes)
                <flux:card class="overflow-hidden p-0">
                    <div class="bg-[#000A67] px-4 py-2.5 text-sm font-semibold text-white">{{ $lignes->first()->poule?->nom ?? 'Poule' }}</div>
                    <table class="w-full text-sm">
                        <thead class="text-xs text-zinc-500">
                            <tr class="border-b border-zinc-100 dark:border-zinc-800">
                                <th class="px-3 py-2 text-left">#</th><th class="px-3 py-2 text-left">Équipe</th>
                                <th class="px-2 py-2 text-center">J</th><th class="px-2 py-2 text-center">G</th><th class="px-2 py-2 text-center">N</th><th class="px-2 py-2 text-center">P</th>
                                <th class="px-2 py-2 text-center">Diff.</th><th class="px-3 py-2 text-center">Pts</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                            @foreach ($lignes as $l)
                                <tr>
                                    <td class="px-3 py-2 tabular-nums text-zinc-500">{{ $l->rang }}</td>
                                    <td class="px-3 py-2 font-medium">{{ $l->equipe?->nom ?? '—' }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->joue }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->gagne }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->nul }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->defaite }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums">{{ $l->difference_but > 0 ? '+' : '' }}{{ $l->difference_but }}</td>
                                    <td class="px-3 py-2 text-center font-bold tabular-nums">{{ $l->points }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </flux:card>
            @empty
                <flux:card class="py-10 text-center xl:col-span-2"><flux:text>Le classement apparaît dès que les poules sont créées.</flux:text></flux:card>
            @endforelse
        </div>
    @endif

    <livewire:admin.tournois.create-tournoi />
</div>
