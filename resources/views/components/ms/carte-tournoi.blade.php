{{-- Carte d'un tournoi : identité, organisateur, statut, accès à son espace. --}}
@props(['t'])
@php $st = $t->statut?->value; @endphp
<article {{ $attributes->merge(['class' => 'ms-carte group relative flex flex-col overflow-hidden transition hover:-translate-y-0.5 hover:shadow-[0_18px_40px_-24px_rgba(0,10,103,.5)]']) }}>
    <div class="relative aspect-[16/9] overflow-hidden bg-ms-navy">
        @if ($t->photo_couverture || $t->logo)
            <img src="{{ asset('storage/'.($t->photo_couverture ?: $t->logo)) }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-[1.03]">
        @else
            <div class="absolute -left-8 top-0 h-full w-16 -skew-x-12 bg-ms-bleu" aria-hidden="true"></div>
            <div class="absolute left-10 top-0 h-full w-4 -skew-x-12 bg-ms-jaune" aria-hidden="true"></div>
            <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute inset-0 m-auto w-2/5 opacity-90">
        @endif
        <span class="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-bold {{ $st === 'en_cours' ? 'bg-ms-jaune text-ms-navy' : ($st === 'ouvert' ? 'bg-white text-ms-bleu' : 'bg-white/90 text-ms-gris') }}">
            @if ($st === 'en_cours')<span class="ms-direct-point size-1.5 rounded-full bg-ms-direct" aria-hidden="true"></span>@endif
            {{ $st === 'en_cours' ? 'En cours' : ($st === 'ouvert' ? 'Inscriptions ouvertes' : 'Terminé') }}
        </span>
    </div>
    <div class="flex flex-1 flex-col p-5">
        <p class="text-xs font-semibold {{ $t->est_mondialito ? 'text-ms-bleu' : 'text-ms-gris' }}">
            {{ $t->est_mondialito ? 'Un tournoi Mondialito Sports' : 'Organisé par '.$t->organise_par.' — accompagné par Mondialito Sports' }}
        </p>
        <h3 class="ms-titre mt-1 text-3xl">
            <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus after:absolute after:inset-0">{{ $t->nom }}</a>
        </h3>
        <p class="mt-1 text-sm text-ms-gris">
            {{ $t->ville?->nom ?? 'Toumodi' }}@if ($t->typeTournoi) — {{ $t->typeTournoi->nom }}@endif
            @if ($t->date_debut) — {{ $t->date_debut->translatedFormat('j M') }}@if ($t->date_fin) au {{ $t->date_fin->translatedFormat('j M Y') }}@endif @endif
        </p>
        @if ($t->description)<p class="mt-3 line-clamp-3 text-sm leading-relaxed">{{ $t->description }}</p>@endif
        <div class="mt-auto flex flex-wrap items-center gap-x-4 gap-y-1 pt-4 text-sm">
            <span class="font-semibold">{{ $t->equipes_count ?? $t->equipes()->count() }} équipes</span>
            @if ($t->parrain)<span class="text-ms-gris">Parrain : {{ $t->parrain }}</span>@endif
            @if ($st === 'termine' && $t->champion)<span class="text-ms-gris">Champion : <strong class="text-ms-navy">{{ $t->champion->nom }}</strong></span>@endif
        </div>
    </div>
</article>
