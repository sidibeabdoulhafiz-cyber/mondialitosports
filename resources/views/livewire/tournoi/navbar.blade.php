@php
    $t = $tournoiActif;
    $onglets = $t ? [
        ['Accueil', route('tournois.show', $t), 'tournois.show'],
        ['Matchs', route('tournois.matchs', $t), 'tournois.matchs'],
        ['Classements', route('tournois.classements', $t), 'tournois.classements'],
        ['Phase finale', route('tournois.phase-finale', $t), 'tournois.phase-finale'],
        ['Équipes', route('tournois.equipes', $t), 'tournois.equipes'],
        ['Statistiques', route('tournois.statistiques', $t), 'tournois.statistiques'],
        ['Comment se joue', route('tournois.schema', $t), 'tournois.schema'],
    ] : [];
    if ($t?->statut?->value === 'ouvert' && \App\Support\Acces::voitInscription()) {
        $onglets[] = ['Inscription', route('tournois.inscription', $t), 'tournois.inscription'];
    }
    if ($t && $aBillets) $onglets[] = ['Billetterie', route('tournois.billets', $t), 'tournois.billets'];
    if ($t && $aVotes) $onglets[] = ['Votes', route('tournois.votes', $t), 'tournois.votes'];
    if ($t && $aLicences && \App\Support\Acces::voitLicences()) $onglets[] = ['Licences', route('tournois.licences', $t), 'tournois.licences'];
    // Billets en vente, vote ouvert : leurs onglets passent juste après Accueil (visibles sans faire défiler sur téléphone)
    if ($onglets) {
        $enAvant = collect($onglets)->filter(fn ($o) => ($o[0] === 'Billetterie' && $billetsEnVente) || ($o[0] === 'Votes' && $voteOuvert));
        $onglets = array_values(array_merge([$onglets[0]], $enAvant->all(), collect($onglets)->slice(1)->reject(fn ($o) => $enAvant->contains($o))->all()));
    }
@endphp
{{--
    Barre de l'espace du tournoi, pensée d'abord pour le téléphone : on doit s'y sentir dans l'application du
    tournoi. Logo et nom du tournoi à gauche, les rubriques (ordinateur), « Suivre » et le compte à
    droite. Le retour au site principal reste discret : petit logo (ordinateur), dans « Plus » (téléphone).
--}}
<div class="contents">
<header class="sticky top-0 z-30 bg-ms-navy text-white shadow-[0_1px_0_rgba(255,255,255,.08)]">
    <div class="mx-auto flex max-w-7xl items-center gap-2 px-2 pb-2 xl:max-w-[1320px] xl:gap-4 xl:pb-3 2xl:max-w-[1800px] pt-[max(0.5rem,env(safe-area-inset-top))] sm:gap-3 sm:px-4">
        @if ($t)
            {{-- Marque de l'espace : le logo et le nom du tournoi, comme une application à part --}}
            <a href="{{ route('tournois.show', $t) }}" wire:navigate
                class="ms-focus flex min-w-0 flex-1 items-center gap-2.5 rounded-full py-0.5 pl-1 md:flex-none md:pr-2"
                aria-label="{{ $t->nom }} : accueil du tournoi">
                @if ($t->logo)
                    <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="size-9 shrink-0 rounded-xl bg-white object-cover ring-1 ring-white/20 xl:size-10">
                @else
                    <span class="grid size-9 shrink-0 place-items-center rounded-xl bg-ms-jaune text-ms-navy xl:size-10" aria-hidden="true">
                        <x-ms.icone-onglet nom="Tournois" epais class="size-5" />
                    </span>
                @endif
                <span class="{{ request()->routeIs('tournois.show') ? 'max-md:sr-only ' : '' }}ms-titre min-w-0 truncate text-lg leading-tight text-white md:max-w-[14rem] lg:max-w-[18rem] xl:text-xl">{{ $t->nom }}</span>
            </a>
        @else
            <a href="{{ route('accueil') }}" wire:navigate
                class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full bg-white py-1 pl-1 pr-4 text-sm font-bold text-ms-navy shadow-sm hover:bg-ms-jaune">
                <span class="grid size-8 place-items-center rounded-full bg-ms-navy text-ms-jaune" aria-hidden="true">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m14 6-6 6 6 6"/></svg>
                </span>
                Site officiel
            </a>
        @endif
        @if ($onglets)
            @php
                // Ordinateur : tous les onglets s'affichent quand la place le permet ; sinon les moins importants passent,
                // un par un, dans « Plus » (calculé en direct selon la largeur de l'écran, voir ongletsAdaptatifs).
                $principales = ['Accueil', 'Matchs', 'Classements', 'Phase finale', 'Équipes'];
                $estChaud = fn ($l) => ($l === 'Billetterie' && $billetsEnVente) || ($l === 'Votes' && $voteOuvert);
                $rang = fn ($l) => $l === 'Accueil' || $estChaud($l) ? 0 : (in_array($l, $principales, true) ? 10 + array_search($l, $principales, true) : 20);
            @endphp
            <nav x-data="ongletsAdaptatifs" class="relative -my-1 hidden min-w-0 flex-1 items-center gap-1 overflow-hidden py-1 md:flex" aria-label="Rubriques du tournoi">
                @foreach ($onglets as $k => [$libelle, $url, $nomRoute])
                    @php $actif = request()->routeIs($nomRoute); @endphp
                    <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif data-onglet="{{ $k }}" data-rang="{{ $actif ? 0 : $rang($libelle) * 100 + $k }}"
                        class="ms-focus inline-flex min-h-10 shrink-0 items-center whitespace-nowrap rounded-full px-3 text-sm font-semibold transition-colors xl:min-h-11 xl:px-3.5 xl:text-[15px] 2xl:px-4 2xl:text-base {{ $actif ? 'bg-white text-ms-navy' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        <x-ms.icone-onglet :nom="$libelle" :epais="$actif" :class="\Illuminate\Support\Arr::toCssClasses(['mr-1.5 size-4 shrink-0 2xl:mr-2 2xl:size-5', 'text-ms-jaune' => ! $actif && $estChaud($libelle)])" />
                        {{ $libelle }}
                        @if ($estChaud($libelle))
                            <x-ms.point-clignotant class="ml-1.5" /><span class="sr-only">{{ $libelle === 'Votes' ? '(vote ouvert)' : '(en vente)' }}</span>
                        @endif
                    </a>
                @endforeach
                <div x-ref="plus" x-show="caches.length" x-cloak class="relative shrink-0" x-on:keydown.escape.window="ouvert = false">
                    <button type="button" x-ref="boutonPlus" x-on:click="basculer()" x-bind:aria-expanded="ouvert" aria-haspopup="menu"
                        class="ms-focus inline-flex min-h-10 items-center gap-1 whitespace-nowrap rounded-full px-3 text-sm font-semibold transition-colors xl:min-h-11 xl:text-[15px] 2xl:text-base"
                        x-bind:class="cacheActif ? 'bg-white text-ms-navy' : 'text-white/75 hover:bg-white/10 hover:text-white'">
                        Plus
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                    {{-- Menu placé hors de la barre (qui masque tout ce qui dépasse) --}}
                    <template x-teleport="body">
                    <div x-show="ouvert" x-cloak x-transition.opacity role="menu" x-on:click.outside="if (! $refs.boutonPlus.contains($event.target)) ouvert = false"
                        x-bind:style="`top: ${position.haut}px; left: ${position.gauche}px`"
                        class="fixed z-50 w-64 rounded-2xl bg-white p-1.5 text-sm text-ms-navy shadow-xl ring-1 ring-ms-ligne">
                        @foreach ($onglets as $k => [$libelle, $url, $nomRoute])
                            @php $actif = request()->routeIs($nomRoute); @endphp
                            <a href="{{ $url }}" wire:navigate role="menuitem" x-show="caches.includes('{{ $k }}')"
                                class="ms-focus flex min-h-11 items-center gap-3 rounded-xl px-3 font-semibold {{ $actif ? 'bg-ms-navy text-white' : 'hover:bg-ms-fond' }}">
                                <x-ms.icone-onglet :nom="$libelle" class="size-5 shrink-0 {{ $actif ? 'text-ms-jaune' : 'text-ms-bleu' }}" />
                                {{ $libelle }}
                            </a>
                        @endforeach
                    </div>
                    </template>
                </div>
            </nav>
        @else
            <span class="hidden flex-1 md:block"></span>
        @endif

        @if ($t)
            {{-- Retour au site principal : discret (ordinateur) ; sur téléphone, il est dans « Plus » --}}
            <a href="{{ route('accueil') }}" wire:navigate title="Site Mondialito Sports" aria-label="Retour au site Mondialito Sports"
                class="ms-focus hidden size-10 shrink-0 place-items-center rounded-full text-white/45 transition hover:bg-white/10 hover:text-white md:grid">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-4 w-auto opacity-80">
            </a>
            {{-- Suivre le tournoi (alertes) --}}
            <div x-data="suiviTournoi({{ $t->id }})" class="relative shrink-0">
                <button type="button" x-on:click="basculer()" x-bind:disabled="occupe || etat === 'chargement'" x-bind:aria-pressed="etat === 'oui'"
                    class="ms-focus inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-full px-2.5 text-sm font-semibold ring-1 transition disabled:opacity-60 sm:px-3"
                    x-bind:class="etat === 'oui' ? 'bg-ms-jaune text-ms-navy ring-ms-jaune' : 'text-white ring-white/30 hover:bg-white/10'"
                    x-bind:aria-label="etat === 'oui' ? 'Vous suivez ce tournoi' : 'Suivre ce tournoi'" aria-label="Suivre ce tournoi">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                    <span class="hidden xl:inline" x-text="etat === 'oui' ? 'Suivi' : 'Suivre'">Suivre</span>
                </button>
                <div x-show="message || aide" x-cloak x-transition.opacity x-on:click.outside="aide = false"
                    class="absolute right-0 top-full z-40 mt-2 w-[min(18rem,calc(100vw-1rem))] rounded-2xl bg-white p-4 text-sm text-ms-navy shadow-xl ring-1 ring-ms-ligne" role="status">
                    <p x-show="message" x-text="message"></p>
                    <div x-show="aide && etat === 'ios'">
                        <p class="font-semibold">Sur iPhone</p>
                        <p class="mt-1 text-ms-gris">Touchez <strong>Partager</strong> puis <strong>Sur l’écran d’accueil</strong>. Ouvrez Mondialito depuis l’icône, puis touchez la cloche.</p>
                    </div>
                    <p x-show="aide && etat === 'bloque'" class="text-ms-gris">Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages du navigateur, puis rechargez la page.</p>
                    <p x-show="aide && etat === 'indisponible'" class="text-ms-gris">Ce navigateur ne reçoit pas les alertes. Essayez Chrome sur Android ou ordinateur.</p>
                </div>
            </div>
        @endif

        {{-- Compte : passage vers l'espace utilisateur et déconnexion, sans quitter le tournoi --}}
        @auth
            @php $u = auth()->user(); @endphp
            <div x-data="{ ouvert: false }" class="relative shrink-0" x-on:keydown.escape.window="ouvert = false">
                <button type="button" x-on:click="ouvert = ! ouvert" x-bind:aria-expanded="ouvert" aria-haspopup="menu" aria-label="Mon compte"
                    class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-white/30 hover:bg-white/10">
                    <x-ms.avatar :user="$u" taille="sm" />
                </button>
                <div x-show="ouvert" x-cloak x-transition.opacity x-on:click.outside="ouvert = false" role="menu"
                    class="absolute right-0 top-full z-40 mt-2 w-64 overflow-hidden rounded-2xl bg-white text-sm text-ms-navy shadow-xl ring-1 ring-ms-ligne">
                    <div class="border-b border-ms-ligne px-4 py-3">
                        <p class="truncate font-bold">{{ $u->name }}</p>
                        <p class="truncate text-xs text-ms-bleu">{{ $u->libelleRole() }}</p>
                    </div>
                    <nav class="py-1" aria-label="Mon compte">
                        @foreach (array_filter([
                            [route('compte'), 'Mon espace'],
                            $u->peutGererEquipe() ? [route('compte.equipes'), 'Mon équipe et licences'] : null,
                            [route('compte.billets'), 'Mes billets'],
                            [route('compte.paiements'), 'Mes paiements'],
                            [route('profile.edit'), 'Mon profil'],
                            [route('security.edit'), 'Sécurité et mot de passe'],
                            $u->peutControler() && ! $u->estAdmin() ? [route('billets.controle.index'), 'Contrôle à l’entrée'] : null,
                        ]) as [$url, $libelle])
                            <a href="{{ $url }}" wire:navigate role="menuitem" class="ms-focus block px-4 py-2.5 font-semibold hover:bg-ms-fond">{{ $libelle }}</a>
                        @endforeach
                        @if ($u->estAdmin())
                            <a href="{{ url('/admin') }}" role="menuitem" class="ms-focus block px-4 py-2.5 font-semibold hover:bg-ms-fond">Administration</a>
                        @endif
                    </nav>
                    <form method="POST" action="{{ route('logout') }}" class="border-t border-ms-ligne" x-data>
                        @csrf
                        {{-- On reste sur la page du tournoi après la déconnexion --}}
                        <input type="hidden" name="retour" x-init="$el.value = window.location.href">
                        <button type="submit" role="menuitem" class="ms-focus block w-full px-4 py-3 text-left font-semibold text-ms-direct hover:bg-red-50">Se déconnecter</button>
                    </form>
                </div>
            </div>
        @else
            {{-- Connexion sans quitter le tournoi : on revient sur cette page ensuite --}}
            <a href="{{ route('connexion') }}" x-data x-bind:href="@js(route('connexion')) + '?retour=' + encodeURIComponent(window.location.href)"
                class="ms-focus inline-flex min-h-10 shrink-0 items-center gap-1.5 rounded-full px-3 text-sm font-semibold ring-1 ring-white/30 hover:bg-white/10" aria-label="Se connecter">
                <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0"/></svg>
                <span class="hidden sm:inline">Connexion</span>
            </a>
        @endauth
    </div>
</header>


@if ($onglets)
    @php
        // Barre du bas (téléphone) : 4 rubriques + « Plus ». Billets en vente ou vote ouvert prennent la 4e place.
        $chaud = fn ($o) => ($o[0] === 'Billetterie' && $billetsEnVente) || ($o[0] === 'Votes' && $voteOuvert);
        $parNom = collect($onglets)->keyBy(0);
        $quatrieme = collect($onglets)->first($chaud) ?? $parNom->get('Phase finale');
        $bas = collect([$parNom->get('Accueil'), $parNom->get('Matchs'), $parNom->get('Classements'), $quatrieme])->filter()->values();
        $plus = collect($onglets)->reject(fn ($o) => $bas->contains(fn ($b) => $b[0] === $o[0]))->values();
        $plusActif = $plus->contains(fn ($o) => request()->routeIs($o[2]));
    @endphp
    <nav x-data="{ plus: false }" x-on:keydown.escape.window="plus = false"
        class="fixed inset-x-0 bottom-0 z-40 border-t border-white/10 bg-ms-navy/97 pb-[env(safe-area-inset-bottom)] text-white shadow-[0_-8px_24px_-12px_rgba(0,10,103,.6)] backdrop-blur md:hidden"
        aria-label="Rubriques du tournoi">
        {{-- Feuille « Plus » --}}
        <div x-show="plus" x-cloak x-transition.opacity class="fixed inset-0 -z-10 bg-ms-navy/40" x-on:click="plus = false" aria-hidden="true"></div>
        <div x-show="plus" x-cloak x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-4 opacity-0"
            class="absolute inset-x-2 bottom-[calc(100%+0.5rem)] rounded-3xl bg-white p-2 text-ms-navy shadow-2xl ring-1 ring-ms-ligne" role="menu">
            @if ($plus->isNotEmpty())<p class="px-3 pb-1 pt-2 text-xs font-bold text-ms-gris">Autres rubriques</p>@endif
            @foreach ($plus as [$libelle, $url, $nomRoute])
                @php $actif = request()->routeIs($nomRoute); @endphp
                <a href="{{ $url }}" wire:navigate role="menuitem" @if ($actif) aria-current="page" @endif
                    class="ms-focus flex min-h-12 items-center gap-3 rounded-2xl px-3 font-semibold {{ $actif ? 'bg-ms-navy text-white' : 'hover:bg-ms-fond' }}">
                    <x-ms.icone-onglet :nom="$libelle" class="size-5 shrink-0 {{ $actif ? 'text-ms-jaune' : 'text-ms-bleu' }}" />
                    <span class="flex-1">{{ $libelle }}</span>
                    @if ($chaud([$libelle]))<x-ms.point-clignotant couleur="rouge" />@endif
                </a>
            @endforeach
            <div class="mt-1 border-t border-ms-ligne pt-1"><x-ms.installer-app /></div>
            <a href="{{ route('accueil') }}" wire:navigate role="menuitem"
                class="ms-focus flex min-h-11 items-center gap-3 rounded-2xl px-3 text-sm font-semibold text-ms-gris hover:bg-ms-fond">
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="m14 6-6 6 6 6"/></svg>
                Site Mondialito Sports
            </a>
        </div>

        <ul class="mx-auto grid max-w-lg grid-cols-5">
            @foreach ($bas as [$libelle, $url, $nomRoute])
                @php $actif = request()->routeIs($nomRoute); @endphp
                <li>
                    <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                        class="ms-focus relative flex min-h-16 flex-col items-center justify-center gap-1 px-1 text-[11px] font-semibold {{ $actif ? 'text-ms-jaune' : 'text-white/75' }}">
                        <span class="relative grid h-8 w-14 place-items-center rounded-full {{ $actif ? 'bg-white/12' : '' }}">
                            <x-ms.icone-onglet :nom="$libelle" :epais="$actif" :class="\Illuminate\Support\Arr::toCssClasses(['size-6', 'text-ms-jaune' => in_array($libelle, ['Billetterie', 'Votes'], true)])" />
                            @if ($chaud([$libelle]))<span class="absolute right-2 top-0.5"><x-ms.point-clignotant couleur="rouge" /></span>@endif
                        </span>
                        <span class="max-w-full truncate">{{ $libelle === 'Phase finale' ? 'Tableau' : $libelle }}</span>
                    </a>
                </li>
            @endforeach
                <li>
                    <button type="button" x-on:click="plus = ! plus" x-bind:aria-expanded="plus" aria-haspopup="menu"
                        class="ms-focus relative flex min-h-16 w-full flex-col items-center justify-center gap-1 px-1 text-[11px] font-semibold {{ $plusActif ? 'text-ms-jaune' : 'text-white/75' }}"
                        x-bind:class="plus && 'text-ms-jaune'">
                        <span class="relative grid h-8 w-14 place-items-center rounded-full {{ $plusActif ? 'bg-white/12' : '' }}">
                            <svg class="size-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>
                            @if ($plus->contains($chaud))<span class="absolute right-2 top-0.5"><x-ms.point-clignotant couleur="rouge" /></span>@endif
                        </span>
                        <span>Plus</span>
                    </button>
                </li>
        </ul>
    </nav>
@endif
</div>
