{{--
    Bandeau « Billets en vente » / « Vote ouvert » : mis en avant avec des icônes qui clignotent,
    sur l'accueil du site et l'accueil du tournoi. Rien ne s'affiche s'il n'y a ni billets ni vote.
--}}
@props(['tournoi' => null])
@php
    $t = $tournoi ?? \App\Models\Tournoi::actif();
    $billets = \App\Support\AVendre::billets($t);
    $votes = \App\Support\AVendre::votes($t);
@endphp
@if ($billets || $votes)
    <div {{ $attributes->class('grid grid-cols-1 gap-3 sm:grid-cols-2') }}>
        @if ($billets)
            <a href="{{ route('tournois.billets', $t) }}" wire:navigate
                class="ms-focus group flex items-center gap-4 rounded-3xl bg-ms-jaune p-4 text-ms-navy shadow-sm ring-1 ring-ms-navy/10 transition hover:-translate-y-0.5 sm:p-5">
                <span class="relative grid size-12 shrink-0 place-items-center rounded-2xl bg-ms-navy text-ms-jaune motion-safe:animate-[ms-clignote_1.6s_ease-in-out_infinite]">
                    <x-ms.icone-billet class="size-7" />
                    <span class="absolute -right-1 -top-1"><x-ms.point-clignotant couleur="rouge" class="size-3.5" /></span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-lg font-extrabold leading-tight">Billets en vente</span>
                    <span class="block text-sm">Réservez votre place · {{ $t->nom }}</span>
                </span>
                <span class="shrink-0 rounded-full bg-ms-navy px-4 py-2 text-sm font-bold text-white group-hover:bg-ms-bleu">Acheter</span>
            </a>
        @endif
        @if ($votes)
            <a href="{{ route('tournois.votes', $t) }}" wire:navigate
                class="ms-focus group flex items-center gap-4 rounded-3xl bg-ms-navy p-4 text-white shadow-sm ring-1 ring-white/10 transition hover:-translate-y-0.5 sm:p-5">
                <span class="relative grid size-12 shrink-0 place-items-center rounded-2xl bg-ms-jaune text-ms-navy motion-safe:animate-[ms-clignote_1.6s_ease-in-out_infinite]">
                    <x-ms.icone-vote class="size-7" />
                    <span class="absolute -right-1 -top-1"><x-ms.point-clignotant couleur="rouge" class="size-3.5" /></span>
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-lg font-extrabold leading-tight">Vote ouvert</span>
                    <span class="block text-sm text-white/80">Soutenez votre favori · {{ $t->nom }}</span>
                </span>
                <span class="shrink-0 rounded-full bg-ms-jaune px-4 py-2 text-sm font-bold text-ms-navy group-hover:brightness-95">Voter</span>
            </a>
        @endif
    </div>
@endif
