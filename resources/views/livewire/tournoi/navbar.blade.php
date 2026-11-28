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
<div>
    {{-- Bandeau de marque --}}
    <header class="bg-ms-navy text-white">
        <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 pt-[max(0.75rem,env(safe-area-inset-top))] pb-3 sm:px-6">
            <a href="{{ route('accueil') }}" wire:navigate class="ms-focus shrink-0 rounded-md" aria-label="Mondialito Sports — site officiel">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="120" height="54" class="h-9 w-auto sm:h-10">
            </a>
            @if ($tournoiActif)
                <p class="min-w-0 flex-1 truncate border-l border-white/20 pl-4">
                    <span class="ms-titre block truncate text-xl text-ms-jaune sm:text-2xl">{{ $tournoiActif->nom }}</span>
                    <span class="block truncate text-xs text-white/70">
                        Géré par Mondialito Sports{{ $tournoiActif->est_mondialito ? '' : ' — '.$tournoiActif->organise_par }}@if ($tournoiActif->date_debut) — {{ $tournoiActif->date_debut->translatedFormat('j M') }}@if ($tournoiActif->date_fin) – {{ $tournoiActif->date_fin->translatedFormat('j M Y') }}@endif @endif
                    </span>
                </p>
            @else
                <span class="flex-1"></span>
            @endif
            <a href="{{ route('accueil') }}" wire:navigate class="ms-focus inline-flex min-h-11 shrink-0 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-white/85 ring-1 ring-white/25 hover:bg-white/10 hover:text-white" aria-label="Retour au site Mondialito Sports">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
                <span class="hidden sm:inline">Retour au site</span><span class="sm:hidden">Site</span>
            </a>
        </div>
    </header>

    {{-- Onglets du tournoi : restent visibles en haut pendant le défilement --}}
    <nav class="sticky top-0 z-30 border-b border-ms-ligne bg-white/95 backdrop-blur" aria-label="Rubriques du tournoi">
        <div class="ms-defile mx-auto flex max-w-6xl gap-1 overflow-x-auto px-2 sm:px-4">
            @foreach ($onglets as [$libelle, $url, $nomRoute])
                @php $actif = request()->routeIs($nomRoute); @endphp
                <a href="{{ $url }}" wire:navigate @if ($actif) aria-current="page" @endif
                    class="ms-focus relative shrink-0 px-3 py-3.5 text-sm font-semibold transition-colors {{ $actif ? 'text-ms-navy' : 'text-ms-gris hover:text-ms-navy' }}">
                    {{ $libelle }}
                    @if ($actif)<span class="absolute inset-x-3 bottom-0 h-[3px] rounded-t bg-ms-jaune ring-1 ring-ms-navy/10" aria-hidden="true"></span>@endif
                </a>
            @endforeach
        </div>
    </nav>
</div>
