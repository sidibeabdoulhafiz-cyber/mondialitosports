<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="ms-titre text-3xl sm:text-4xl">Phase finale</h1>
            <p class="mt-1 text-sm text-ms-gris">{{ $tournoi->nom }}</p>
        </div>
        <x-partage :titre="'Phase finale · '.$tournoi->nom" texte="Le tableau des phases finales" />
    </div>

    <div class="mt-6">
        @if (! $prete || $phases->isEmpty())
            <div class="mb-6 rounded-3xl bg-ms-navy p-5 text-white">
                <p class="font-bold">Le tableau est prêt : il attend ses équipes.</p>
                @if ($tournoi->estElimination())
                    <p class="mt-1 text-sm text-white/80">Les noms des équipes apparaîtront ici dès la publication du tirage au sort.</p>
                @else
                    <p class="mt-1 text-sm text-white/80">Les noms remplaceront « 1er A », « 2e B »… à la fin des poules. En attendant, suivez la course à la qualification.</p>
                    <a href="{{ route('tournois.classements', $tournoi) }}" wire:navigate class="mt-3 inline-flex min-h-10 items-center rounded-full bg-white px-4 text-sm font-bold text-ms-navy">Voir les classements</a>
                @endif
            </div>
            <x-ms.schema-tournoi :tournoi="$tournoi" partie="tableau" />
            <p class="mt-6 text-sm"><a href="{{ route('tournois.schema', $tournoi) }}" wire:navigate class="ms-lien">Comment se joue le tournoi : le schéma complet, à imprimer</a></p>
        @else
            <x-ms.bracket :phases="$phases" :croisements="$croisements" />
            <x-ms.decisions-competition :tournoi="$tournoi" class="mt-8" />
            <p class="mt-6 text-sm"><a href="{{ route('tournois.schema', $tournoi) }}" wire:navigate class="ms-lien">Comment se joue le tournoi : règles et schéma</a></p>
        @endif
    </div>
</div>
