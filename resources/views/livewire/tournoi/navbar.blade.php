@php
    $t = $tournoiActif;
    $onglets = $t ? [
        ['Accueil', route('tournois.show', $t), 'tournois.show'],
        ['Matchs', route('tournois.matchs', $t), 'tournois.matchs'],
        ['Classements', route('tournois.classements', $t), 'tournois.classements'],
        ['Phase finale', route('tournois.phase-finale', $t), 'tournois.phase-finale'],
        ['Équipes', route('tournois.equipes', $t), 'tournois.equipes'],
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
    Barre de l'espace du tournoi, pensée d'abord pour le téléphone : une seule ligne,
    « Site » à gauche, les rubriques au centre (défilement au doigt), « Suivre » à droite.
    Le nom du tournoi n'y figure plus : il est dans l'en-tête sur l'image de couverture.
--}}
<header class="sticky top-0 z-30 bg-ms-navy/95 text-white shadow-[0_1px_0_rgba(255,255,255,.08)] backdrop-blur supports-[backdrop-filter]:bg-ms-navy/85">
    <div class="mx-auto flex max-w-6xl items-center gap-2 px-2 pb-2 pt-[max(0.5rem,env(safe-area-inset-top))] sm:gap-3 sm:px-4">
        <a href="{{ route('accueil') }}" wire:navigate
            class="ms-focus group inline-flex min-h-10 shrink-0 items-center gap-2 rounded-full bg-white py-1 pl-1 pr-1 text-sm font-bold text-ms-navy shadow-sm transition hover:bg-ms-jaune sm:pr-4"
            aria-label="Retour au site officiel Mondialito Sports">
            <span class="grid size-8 place-items-center rounded-full bg-ms-navy text-ms-jaune transition group-hover:-translate-x-0.5" aria-hidden="true">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m14 6-6 6 6 6"/></svg>
            </span>
            <span class="hidden sm:inline">Site officiel</span>
        </a>

        @if ($onglets)
            <nav class="ms-defile relative -my-1 flex min-w-0 flex-1 snap-x gap-1 overflow-x-auto py-1 [mask-image:linear-gradient(90deg,#000_calc(100%-24px),transparent)] pr-4" aria-label="Rubriques du tournoi">
                @foreach ($onglets as [$libelle, $url, $nomRoute])
                    @php $actif = request()->routeIs($nomRoute); @endphp
                    <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                        class="ms-focus inline-flex min-h-10 shrink-0 snap-start items-center rounded-full px-3.5 text-sm font-semibold transition-colors {{ $actif ? 'bg-white text-ms-navy' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                        @if ($libelle === 'Billetterie')
                            <x-ms.icone-billet class="mr-1.5 size-4 {{ $actif ? '' : 'text-ms-jaune' }}" />
                        @elseif ($libelle === 'Votes')
                            <x-ms.icone-vote class="mr-1.5 size-4 {{ $actif ? '' : 'text-ms-jaune' }}" />
                        @endif
                        {{ $libelle }}
                        @if (($libelle === 'Billetterie' && $billetsEnVente) || ($libelle === 'Votes' && $voteOuvert))
                            <x-ms.point-clignotant class="ml-1.5" /><span class="sr-only">{{ $libelle === 'Votes' ? '(vote ouvert)' : '(en vente)' }}</span>
                        @endif
                    </a>
                @endforeach
            </nav>
        @else
            <span class="flex-1"></span>
        @endif

        @if ($t)
            {{-- Suivre le tournoi (alertes) --}}
            <div x-data="suiviTournoi({{ $t->id }})" class="relative shrink-0">
                <button type="button" x-on:click="basculer()" x-bind:disabled="occupe || etat === 'chargement'" x-bind:aria-pressed="etat === 'oui'"
                    class="ms-focus inline-flex min-h-10 min-w-10 items-center justify-center gap-1.5 rounded-full px-2.5 text-sm font-semibold ring-1 transition disabled:opacity-60 sm:px-3"
                    x-bind:class="etat === 'oui' ? 'bg-ms-jaune text-ms-navy ring-ms-jaune' : 'text-white ring-white/30 hover:bg-white/10'"
                    x-bind:aria-label="etat === 'oui' ? 'Vous suivez ce tournoi' : 'Suivre ce tournoi'" aria-label="Suivre ce tournoi">
                    <svg class="size-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                    <span class="hidden sm:inline" x-text="etat === 'oui' ? 'Suivi' : 'Suivre'">Suivre</span>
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
