<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 sm:py-14">
            <h1 class="ms-titre text-4xl uppercase sm:text-6xl">Historique</h1>
            <p class="mt-3 max-w-xl text-white/80 sm:text-lg">Les éditions passées : leurs champions, leurs chiffres et ce qu’il faut en retenir.</p>
            <a href="{{ route('palmares') }}" wire:navigate class="ms-focus mt-5 inline-flex min-h-11 items-center gap-2 rounded-full bg-ms-jaune px-5 font-bold text-ms-navy">Voir le palmarès</a>
        </div>
    </header>
    <div class="mx-auto max-w-6xl space-y-5 px-4 py-8 sm:px-6">
        @forelse ($tournois as $t)
            @php
                $ch = $chiffres[$t->id];
                $champion = $t->distinctions->firstWhere('type', 'champion');
                $buteurs = $t->distinctions->where('type', 'meilleur_buteur');
            @endphp
            <article class="ms-carte overflow-hidden sm:flex" wire:key="h-{{ $t->id }}">
                @if ($t->image_couverture)
                    <img src="{{ asset('storage/'.$t->image_couverture) }}" alt="" class="h-44 w-full object-cover sm:h-auto sm:w-64" loading="lazy">
                @endif
                <div class="min-w-0 flex-1 space-y-3 p-5">
                    <div>
                        <p class="text-sm font-semibold text-ms-bleu">{{ $t->date_debut?->translatedFormat('F Y') }}@if ($t->ville) · {{ $t->ville->nom }}@endif</p>
                        <h2 class="ms-titre text-2xl">{{ $t->nom }}</h2>
                    </div>
                    @if ($champion?->equipe)
                        <p class="flex items-center gap-2 font-bold">
                            <svg class="size-5 text-amber-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17 3V2H7v1H3v4a4 4 0 0 0 4 4h.4A5 5 0 0 0 11 13.9V17H8v2h8v-2h-3v-3.1a5 5 0 0 0 3.6-2.9h.4a4 4 0 0 0 4-4V3h-4ZM5 7V5h2v4a2 2 0 0 1-2-2Zm14 0a2 2 0 0 1-2 2V5h2v2Z"/></svg>
                            Champion : {{ $champion->equipe->nom }}
                        </p>
                    @endif
                    @if ($buteurs->isNotEmpty())
                        <p class="text-sm">Meilleur buteur : {{ $buteurs->map(fn ($b) => trim($b->joueur?->prenom.' '.$b->joueur?->nom).($b->valeur ? ' ('.$b->valeur.')' : ''))->implode(', ') }}</p>
                    @endif
                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-sm text-ms-gris">
                        <div><dt class="inline">Équipes :</dt> <dd class="inline font-semibold text-ms-navy">{{ $ch['equipes'] }}</dd></div>
                        <div><dt class="inline">Matchs :</dt> <dd class="inline font-semibold text-ms-navy">{{ $ch['matchs'] }}</dd></div>
                        <div><dt class="inline">Buts :</dt> <dd class="inline font-semibold text-ms-navy">{{ $ch['buts'] }}</dd></div>
                        @if ($ch['moyenne'] !== null)<div><dt class="inline">Moyenne :</dt> <dd class="inline font-semibold text-ms-navy">{{ str_replace('.', ',', $ch['moyenne']) }} buts par match</dd></div>@endif
                    </dl>
                    @if ($t->bilan)
                        <p class="text-sm leading-relaxed">{{ $t->bilan }}</p>
                    @endif
                    <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-lien inline-block text-sm">Résultats, classements et tableau</a>
                </div>
            </article>
        @empty
            <p class="ms-carte p-8 text-center text-ms-gris">L’historique des tournois sera publié ici à la fin de chaque édition.</p>
        @endforelse
    </div>
</div>
