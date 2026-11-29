<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl sm:text-5xl">Votes et distinctions</h1>
            <p class="mt-3 max-w-2xl text-white/80">Meilleur joueur, meilleur buteur, fair-play : votre voix compte pour récompenser les talents de nos tournois.</p>
        </div>
    </header>

    <div class="mx-auto max-w-6xl space-y-12 px-4 py-10 sm:px-6 sm:py-14">
        <section aria-labelledby="t-ouverts">
            <h2 id="t-ouverts" class="ms-titre text-2xl sm:text-3xl">En cours</h2>
            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($ouverts as $v)
                    <a href="{{ route('votes.show', $v) }}" wire:navigate wire:key="v-{{ $v->id }}" class="ms-carte ms-focus flex flex-col overflow-hidden p-5 hover:ring-ms-bleu/40">
                        @if ($v->image)<img src="{{ asset('storage/'.$v->image) }}" alt="" loading="lazy" decoding="async" class="-mx-5 -mt-5 mb-4 aspect-[16/9] w-[calc(100%+2.5rem)] max-w-none object-cover">@endif
                        <p class="text-xs font-semibold {{ $v->etat() === 'ouvert' ? 'text-ms-bleu' : 'text-ms-gris' }}">
                            {{ $v->etat() === 'ouvert' ? 'Vote ouvert' : 'Ouverture le '.$v->debut_at->translatedFormat('j M, H\hi') }}
                            @if ($v->etat() === 'ouvert' && $v->fin_at) · jusqu’au {{ $v->fin_at->translatedFormat('j M, H\hi') }} @endif
                        </p>
                        <h3 class="mt-2 text-lg font-bold leading-snug">{{ $v->titre }}</h3>
                        @if ($v->tournoi)<p class="text-sm text-ms-gris">{{ $v->tournoi->nom }}</p>@endif
                        <p class="mt-auto pt-4 text-sm"><span class="font-semibold">{{ $v->candidats_count }} candidats</span> · {{ $v->estGratuit() ? 'Gratuit, une voix par compte' : $v->prixFormate().' la voix' }}</p>
                    </a>
                @empty
                    <p class="ms-carte px-6 py-10 text-center text-ms-gris sm:col-span-2 lg:col-span-3">Aucun vote en cours. Les prochaines distinctions seront annoncées dans nos actualités.</p>
                @endforelse
            </div>
        </section>

        @if ($clos->isNotEmpty())
            <section aria-labelledby="t-clos">
                <h2 id="t-clos" class="ms-titre text-2xl sm:text-3xl">Votes terminés</h2>
                <ul class="mt-4 divide-y divide-ms-ligne overflow-hidden rounded-3xl bg-white ring-1 ring-ms-ligne">
                    @foreach ($clos as $v)
                        <li><a href="{{ route('votes.show', $v) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 px-5 py-4 hover:bg-ms-fond">
                            <span><span class="font-semibold">{{ $v->titre }}</span>@if ($v->tournoi)<span class="block text-sm text-ms-gris">{{ $v->tournoi->nom }}</span>@endif</span>
                            <span class="shrink-0 text-sm text-ms-bleu">{{ $v->resultats_publics ? 'Résultats' : 'Voir' }}</span>
                        </a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
