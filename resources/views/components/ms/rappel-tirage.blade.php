{{--
    Rappel du tirage au sort, étape phare du tournoi : date, heure, lieu, compte à rebours.
    format = 'boite' (accueil du tournoi) ou 'bande' (haut des autres pages du tournoi).
    Réservé à l'administration et aux présidents des équipes inscrites (mission §4) : le public ne le voit pas.
--}}
@props(['tournoi', 'format' => 'boite'])
@if ($tournoi?->tirageAVenir() && $tournoi->tirageConcerne(auth()->user()))
    @php
        $t = $tournoi;
        $quand = ucfirst($t->tirage_at->translatedFormat('l j F')).' à '.$t->tirage_at->format('H\hi');
        $compte = $t->compteTirage();
    @endphp
    @if ($format === 'bande')
        <div {{ $attributes->merge(['class' => 'bg-ms-jaune text-ms-navy']) }} role="note">
            <p class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-2 gap-y-0.5 px-4 py-2 text-sm sm:px-6">
                <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7Zm-2 7h14v11H5V9Z"/></svg>
                <strong>Tirage au sort</strong>
                <span>{{ $quand }}@if ($t->tirage_lieu) · {{ $t->tirage_lieu }}@endif</span>
                <span class="rounded-full bg-ms-navy px-2 py-0.5 text-xs font-bold text-ms-jaune">{{ $compte }}</span>
            </p>
        </div>
    @else
        <section {{ $attributes->merge(['class' => 'relative overflow-hidden rounded-3xl bg-ms-navy p-5 text-white sm:p-6']) }} aria-labelledby="titre-tirage">
            <div class="absolute -right-10 -top-10 size-40 rounded-full bg-ms-bleu/60 blur-2xl" aria-hidden="true"></div>
            <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center">
                <div class="grid size-16 shrink-0 place-items-center rounded-2xl bg-ms-jaune text-center text-ms-navy">
                    <span class="block text-[11px] font-bold uppercase leading-none">{{ $t->tirage_at->translatedFormat('M') }}</span>
                    <span class="ms-score block text-3xl leading-none">{{ $t->tirage_at->format('j') }}</span>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="flex flex-wrap items-center gap-2">
                        <span id="titre-tirage" class="ms-titre text-2xl">Tirage au sort</span>
                        <span class="rounded-full bg-ms-jaune px-2.5 py-0.5 text-xs font-bold text-ms-navy">{{ $compte }}</span>
                    </p>
                    <p class="mt-1 font-semibold text-ms-jaune">{{ $quand }}@if ($t->tirage_lieu) · {{ $t->tirage_lieu }}@endif</p>
                    <p class="mt-1 text-sm text-white/80">{{ $t->tirage_infos ?: 'Les équipes découvriront leur poule et leurs adversaires. Présidents, soyez présents !' }}</p>
                </div>
            </div>
        </section>
    @endif
@endif
