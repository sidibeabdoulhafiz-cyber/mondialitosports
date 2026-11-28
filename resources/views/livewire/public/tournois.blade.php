<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-5xl sm:text-6xl">Tournois</h1>
            <p class="mt-3 max-w-2xl text-white/80">
                L’organisation de tournois est l’une des activités de Mondialito Sports. Retrouvez ici nos compétitions et celles que nous organisons pour d’autres :
                calendrier, résultats, classements et inscriptions.
            </p>
            <a href="{{ route('contact') }}" wire:navigate class="ms-focus mt-6 inline-flex rounded-full px-5 py-2.5 text-sm font-semibold ring-1 ring-white/35 hover:bg-white/10">Confier votre tournoi à Mondialito Sports</a>
        </div>
    </header>

    <div class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6 sm:py-14">
        @if ($tournois->isEmpty())
            <div class="ms-carte px-6 py-14 text-center text-ms-gris">Les prochains tournois seront annoncés ici et dans nos actualités.</div>
        @else
            <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($tournois as $t)
                    <x-ms.carte-tournoi :t="$t" wire:key="t-{{ $t->id }}" />
                @endforeach
            </div>
        @endif

        <x-ms.annonces emplacement="tournoi" class="!py-0" />
    </div>
</div>
