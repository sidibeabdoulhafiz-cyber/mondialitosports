@php
    $t = $tournoiActif;
    $onglets = $t ? [
        ['Accueil', route('tournois.show', $t), 'tournois.show'],
        ['Matchs', route('tournois.matchs', $t), 'tournois.matchs'],
        ['Classements', route('tournois.classements', $t), 'tournois.classements'],
        ['Phase finale', route('tournois.phase-finale', $t), 'tournois.phase-finale'],
        ['Équipes', route('tournois.equipes', $t), 'tournois.equipes'],
    ] : [];
    if ($t?->statut?->value === 'ouvert') {
        $onglets[] = ['Inscription', route('tournois.inscription', $t), 'tournois.inscription'];
    }
    if ($t && $aBillets) $onglets[] = ['Billetterie', route('tournois.billets', $t), 'tournois.billets'];
    if ($t && $aVotes) $onglets[] = ['Votes', route('tournois.votes', $t), 'tournois.votes'];
    if ($t && $aLicences) $onglets[] = ['Licences', route('tournois.licences', $t), 'tournois.licences'];
@endphp
{{-- Une seule barre pour l'espace du tournoi : retour au site officiel, nom du tournoi, « Suivre », puis les rubriques. --}}
<header class="sticky top-0 z-30 bg-ms-navy text-white shadow-[0_1px_0_rgba(255,255,255,.08)]">
    <div class="mx-auto flex max-w-6xl items-center gap-3 px-3 pb-2 pt-[max(0.6rem,env(safe-area-inset-top))] sm:gap-4 sm:px-6">
        <a href="{{ route('accueil') }}" wire:navigate
            class="ms-focus group inline-flex shrink-0 items-center gap-2 rounded-full bg-white py-1 pl-1 pr-3 text-sm font-bold text-ms-navy shadow-sm transition hover:bg-ms-jaune sm:pr-4"
            aria-label="Retour au site officiel Mondialito Sports">
            <span class="grid size-8 place-items-center rounded-full bg-ms-navy text-ms-jaune transition group-hover:-translate-x-0.5" aria-hidden="true">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6"><path d="m14 6-6 6 6 6"/></svg>
            </span>
            <span class="hidden sm:inline">Site officiel</span><span class="sm:hidden">Site</span>
        </a>

        @if ($t)
            <div class="flex min-w-0 flex-1 items-center gap-2.5">
                @if ($t->logo)
                    <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="hidden size-9 shrink-0 rounded-full bg-white object-cover ring-2 ring-white/20 sm:block">
                @endif
                <p class="min-w-0">
                    <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-titre block truncate text-lg leading-tight text-ms-jaune sm:text-xl">{{ $t->nom }}</a>
                    <span class="block truncate text-[11px] text-white/65 sm:text-xs">
                        {{ $t->est_mondialito ? 'Mondialito Sports' : 'Géré par Mondialito Sports · '.$t->organise_par }}@if ($t->date_debut) · {{ $t->date_debut->translatedFormat('j M') }}@if ($t->date_fin) – {{ $t->date_fin->translatedFormat('j M Y') }}@endif @endif
                    </span>
                </p>
            </div>

            {{-- Suivre le tournoi (alertes) --}}
            <div x-data="suiviTournoi({{ $t->id }})" class="relative shrink-0">
                <button type="button" x-on:click="basculer()" x-bind:disabled="occupe || etat === 'chargement'" x-bind:aria-pressed="etat === 'oui'"
                    class="ms-focus inline-flex min-h-10 items-center gap-1.5 rounded-full px-3 text-sm font-semibold ring-1 transition disabled:opacity-60"
                    x-bind:class="etat === 'oui' ? 'bg-ms-jaune text-ms-navy ring-ms-jaune' : 'text-white ring-white/30 hover:bg-white/10'">
                    <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.9 1.9 0 0 0 3.4 0"/></svg>
                    <span x-text="etat === 'oui' ? 'Suivi' : 'Suivre'">Suivre</span>
                </button>
                <div x-show="message || aide" x-cloak x-transition.opacity x-on:click.outside="aide = false"
                    class="absolute right-0 top-full z-40 mt-2 w-72 rounded-2xl bg-white p-4 text-sm text-ms-navy shadow-xl ring-1 ring-ms-ligne" role="status">
                    <p x-show="message" x-text="message"></p>
                    <div x-show="aide && etat === 'ios'">
                        <p class="font-semibold">Sur iPhone</p>
                        <p class="mt-1 text-ms-gris">Touchez <strong>Partager</strong> puis <strong>Sur l’écran d’accueil</strong>. Ouvrez Mondialito depuis l’icône, puis touchez « Suivre ».</p>
                    </div>
                    <p x-show="aide && etat === 'bloque'" class="text-ms-gris">Les notifications sont bloquées pour ce site. Autorisez-les dans les réglages du navigateur, puis rechargez la page.</p>
                    <p x-show="aide && etat === 'indisponible'" class="text-ms-gris">Ce navigateur ne reçoit pas les alertes. Essayez Chrome sur Android ou ordinateur.</p>
                </div>
            </div>
        @endif
    </div>

    {{-- Rubriques du tournoi --}}
    @if ($onglets)
        <nav class="ms-defile mx-auto flex max-w-6xl gap-1 overflow-x-auto px-2 pb-2 sm:px-5" aria-label="Rubriques du tournoi">
            @foreach ($onglets as [$libelle, $url, $nomRoute])
                @php $actif = request()->routeIs($nomRoute); @endphp
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus shrink-0 rounded-full px-3.5 py-2 text-sm font-semibold transition-colors {{ $actif ? 'bg-white text-ms-navy' : 'text-white/75 hover:bg-white/10 hover:text-white' }}">
                    {{ $libelle }}
                </a>
            @endforeach
        </nav>
    @endif
</header>
