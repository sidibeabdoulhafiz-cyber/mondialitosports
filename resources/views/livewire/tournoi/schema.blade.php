<div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-10 print:max-w-none print:p-0">
    @unless ($apercu)
    <div class="mb-6 flex flex-wrap items-end justify-between gap-4 print:mb-3">
        <div>
            <p class="text-sm font-semibold text-ms-bleu">{{ $tournoi->nom }}</p>
            <p class="text-sm text-ms-gris">{{ collect([$tournoi->date_debut?->translatedFormat('j F Y'), $tournoi->ville?->nom])->filter()->implode(' · ') }}</p>
        </div>
        <div class="flex flex-wrap gap-2 print:hidden">
            <button type="button" onclick="window.print()" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-ms-navy px-5 text-sm font-bold text-white">
                <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
                Imprimer
            </button>
            <x-partage :url="route('tournois.schema', $tournoi)" :titre="'Comment se joue · '.$tournoi->nom" texte="Le parcours du tournoi, jusqu’à la finale" />
        </div>
    </div>
    @endunless
    <x-ms.schema-tournoi :tournoi="$tournoi" />
</div>
