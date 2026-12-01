<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl sm:text-5xl">Statistiques et carrières</h1>
            <p class="mt-3 max-w-2xl text-white/80 sm:text-lg">Chaque joueur garde sa carrière d’un tournoi à l’autre, même s’il change d’équipe. Retrouvez aussi le bilan des équipes, des présidents et des entraîneurs.</p>
            <label class="mt-5 block max-w-md">
                <span class="sr-only">Chercher un nom</span>
                <input type="search" wire:model.live.debounce.400ms="recherche" placeholder="Chercher un nom" class="ms-focus min-h-12 w-full rounded-full border-0 bg-white px-5 text-ms-navy">
            </label>
        </div>
    </header>
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <nav class="flex flex-wrap gap-2" aria-label="Type de fiche">
            @foreach (['joueurs' => 'Joueurs', 'equipes' => 'Équipes', 'presidents' => 'Présidents', 'entraineurs' => 'Entraîneurs'] as $cle => $libelle)
                <button type="button" wire:click="$set('onglet', '{{ $cle }}')" @class(['ms-focus min-h-11 rounded-full px-4 text-sm font-semibold', 'bg-ms-navy text-white' => $onglet === $cle, 'bg-white text-ms-navy ring-1 ring-ms-ligne' => $onglet !== $cle]) aria-pressed="{{ $onglet === $cle ? 'true' : 'false' }}">{{ $libelle }}</button>
            @endforeach
        </nav>
        <ul class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($resultats as $r)
                @php
                    [$lien, $nom, $detail] = match ($onglet) {
                        'equipes' => [route('carrieres.club', $r), $r->nom, $r->equipes_count.' participation'.($r->equipes_count > 1 ? 's' : '')],
                        'presidents' => [route('carrieres.president', $r->id), $r->name, $r->equipes_presidees_count.' équipe'.($r->equipes_presidees_count > 1 ? 's' : '').' inscrite'.($r->equipes_presidees_count > 1 ? 's' : '')],
                        'entraineurs' => [route('carrieres.entraineur', $r), $r->nomComplet(), $r->equipes_count.' équipe'.($r->equipes_count > 1 ? 's' : '').' entraînée'.($r->equipes_count > 1 ? 's' : '')],
                        default => [route('carrieres.joueur', $r), $r->nomComplet(), $r->joueurs_count.' tournoi'.($r->joueurs_count > 1 ? 's' : '')],
                    };
                @endphp
                <li wire:key="r-{{ $onglet }}-{{ $r->id }}">
                    <a href="{{ $lien }}" wire:navigate class="ms-carte ms-focus flex min-h-16 items-center justify-between gap-3 p-4 hover:ring-2 hover:ring-ms-bleu">
                        <span class="min-w-0"><span class="block truncate font-bold">{{ $nom }}</span><span class="text-sm text-ms-gris">{{ $detail }}</span></span>
                        <span aria-hidden="true" class="text-ms-bleu">→</span>
                    </a>
                </li>
            @empty
                <li class="ms-carte p-8 text-center text-ms-gris sm:col-span-2 lg:col-span-3">Aucune fiche {{ $recherche !== '' ? 'pour cette recherche' : 'pour le moment' }}.</li>
            @endforelse
        </ul>
    </div>
</div>
