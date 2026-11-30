{{--
    Présentation d'un tournoi.
    La « signature » en bas de carte dit qui gère et à qui appartient le tournoi.
    Le statut reste une mention discrète (en cours / à venir / terminé).
--}}
@props(['t'])
@php
    $st = $t->statut?->value;
    $statut = ['en_cours' => 'En cours', 'ouvert' => 'Inscriptions ouvertes', 'termine' => 'Terminé', 'annule' => 'Annulé', 'brouillon' => 'Prochaine édition'][$st] ?? null;
    $public = $t->estPublic();
@endphp
<article {{ $attributes->merge(['class' => 'ms-carte group relative flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgba(0,10,103,.5)]']) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-ms-navy">
        @if ($t->photo_couverture || $t->logo)
            <img src="{{ asset('storage/'.($t->photo_couverture ?: $t->logo)) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="absolute -left-8 top-0 h-full w-16 -skew-x-12 bg-ms-bleu" aria-hidden="true"></div>
            <div class="absolute left-10 top-0 h-full w-4 -skew-x-12 bg-ms-jaune" aria-hidden="true"></div>
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute inset-0 m-auto w-2/5 opacity-90">
        @endif
        @if ($statut)
            <span class="absolute right-3 top-3 inline-flex items-center gap-1.5 rounded-full bg-black/45 px-2.5 py-1 text-xs font-medium text-white backdrop-blur-sm">
                @if ($st === 'en_cours')<span class="ms-direct-point size-1.5 rounded-full bg-ms-jaune" aria-hidden="true"></span>@endif
                {{ $statut }}
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-5">
        <h3 class="ms-titre text-2xl">
            @if ($public)
                <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus after:absolute after:inset-0">{{ $t->nom }}</a>
            @else
                {{ $t->nom }}
            @endif
        </h3>
        <p class="mt-1 text-sm text-ms-gris">
            {{ $t->ville?->nom ?? 'Toumodi' }}@if ($t->typeTournoi) · {{ $t->typeTournoi->nom }}@endif
            @if ($t->date_debut) · {{ $t->date_debut->translatedFormat('F Y') }}@endif
        </p>
        @if ($chg = $t->changementDate())
            <p class="mt-2 inline-flex w-fit items-center gap-1.5 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-900">{{ $chg['texte'] }}</p>
        @endif
        @if ($t->description)<p class="mt-3 line-clamp-3 text-sm leading-relaxed">{{ $t->description }}</p>@endif
        @if ($st === 'brouillon')<p class="mt-3 text-sm font-semibold text-ms-bleu">Prochaine édition bientôt annoncée.</p>@endif
        @if ($t->parrain)<p class="mt-3 text-sm text-ms-gris">Parrain : <span class="font-semibold text-ms-navy">{{ $t->parrain }}</span></p>@endif
        @if ($st === 'termine' && $t->champion)<p class="mt-1 text-sm text-ms-gris">Champion : <span class="font-semibold text-ms-navy">{{ $t->champion->nom }}</span></p>@endif

    </div>
</article>
