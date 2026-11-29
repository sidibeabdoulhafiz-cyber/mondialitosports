{{--
    En-tête du back-office d'une équipe (espace président) : retour à « Mes équipes », carte de l'équipe,
    et onglets Joueurs / Licences / Règles. Toujours le même, en haut de chaque page de l'équipe :
    le président sait où il est et comment revenir.
--}}
@props(['equipe', 'actif' => 'joueurs'])
@php
    $t = $equipe->tournoi;
    $statut = $equipe->statut?->value;
    $badges = ['approuve' => 'bg-green-100 text-green-800', 'en_attente' => 'bg-ms-jaune/60 text-ms-navy', 'rejete' => 'bg-red-100 text-red-800', 'disqualifiee' => 'bg-gray-200 text-gray-700'];
    $onglets = [
        'joueurs' => ['Joueurs', route('compte.effectif', $equipe), 'M16 11a4 4 0 1 0-8 0 4 4 0 0 0 8 0zM4 21a8 8 0 0 1 16 0'],
        'licences' => ['Licences', route('compte.licences', $equipe), 'M3 6h18v12H3zM7 10h4M7 14h6M15 10h2'],
        'regles' => ['Règles', route('compte.regles', $equipe), 'M6 4h9l3 3v13H6zM9 10h6M9 14h6'],
    ];
@endphp
<div class="mb-6">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('compte.equipes') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            Mes équipes
        </a>
        @if ($t)
            <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ms-bleu hover:bg-white">
                Page du tournoi
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
            </a>
        @endif
    </div>

    <div class="flex items-center gap-4 rounded-3xl bg-ms-navy p-4 text-white sm:p-5">
        <x-ms.equipe-logo :equipe="$equipe" taille="lg" />
        <div class="min-w-0 flex-1">
            <h1 class="ms-titre truncate text-2xl sm:text-3xl">{{ $equipe->nom }}</h1>
            <p class="truncate text-sm text-white/75">{{ $t?->nom }}@if ($t?->date_debut) · {{ $t->date_debut->translatedFormat('j M') }} – {{ $t->date_fin?->translatedFormat('j M Y') }}@endif</p>
        </div>
        <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $badges[$statut] ?? 'bg-white/15' }}">{{ $equipe->statut?->label() }}</span>
    </div>

    <nav class="mt-4 grid grid-cols-3 gap-1 rounded-full bg-white p-1 ring-1 ring-ms-ligne sm:inline-grid sm:w-[28rem]" aria-label="Gestion de l’équipe">
        @foreach ($onglets as $cle => [$libelle, $url, $icone])
            <a href="{{ $url }}" wire:navigate @if ($actif === $cle) aria-current="page" @endif
                class="ms-focus flex min-h-11 items-center justify-center gap-1.5 rounded-full px-2 text-sm font-bold transition {{ $actif === $cle ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icone }}"/></svg>
                {{ $libelle }}
            </a>
        @endforeach
    </nav>

    @if ($statut === 'en_attente')
        <p class="mt-4 rounded-2xl bg-ms-jaune/40 px-4 py-3 text-sm">Inscription en attente de validation : vous pouvez déjà ajouter vos joueurs. Les licences s’activent une fois l’équipe inscrite.</p>
    @endif
</div>
