<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl sm:text-5xl">Tournois</h1>
            <p class="mt-3 max-w-2xl text-white/80">
                Les compétitions de Mondialito Sports et les tournois que nous organisons ou gérons pour nos partenaires.
            </p>
            <a href="{{ route('contact') }}" wire:navigate class="ms-focus mt-6 inline-flex rounded-full px-5 py-2.5 text-sm font-semibold ring-1 ring-white/35 hover:bg-white/10">Confier votre tournoi à Mondialito Sports</a>
        </div>
    </header>

    <div class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6 sm:py-14">
        @if ($competitions->isNotEmpty())
            <section aria-labelledby="t-competitions">
                <h2 id="t-competitions" class="ms-titre text-3xl sm:text-4xl">Nos compétitions</h2>
                <p class="mt-2 max-w-2xl text-ms-gris">Les compétitions créées et portées par Mondialito Sports, d’une édition à l’autre.</p>
                <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($competitions as $t)
                        <x-ms.carte-tournoi :t="$t" wire:key="c-{{ $t->id }}" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($organises->isNotEmpty())
            <section aria-labelledby="t-organises">
                <h2 id="t-organises" class="ms-titre text-3xl sm:text-4xl">Tournois organisés par Mondialito Sports</h2>
                <p class="mt-2 max-w-2xl text-ms-gris">Éditions, tournois et challenges organisés ou gérés par Mondialito Sports, y compris pour des partenaires.</p>
                <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($organises as $t)
                        <x-ms.carte-tournoi :t="$t" wire:key="t-{{ $t->id }}" />
                    @endforeach
                </div>
            </section>
        @endif

        @if ($competitions->isEmpty() && $organises->isEmpty())
            <div class="ms-carte px-6 py-14 text-center text-ms-gris">Les prochains tournois seront annoncés ici et dans nos actualités.</div>
        @endif

        <x-ms.annonces emplacement="tournoi" class="!py-0" />
    </div>
</div>
