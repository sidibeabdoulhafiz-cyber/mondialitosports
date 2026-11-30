{{-- Le « tableau d'affichage » : grand score navy et jaune, façon affiches Mondialito. Pour le match en direct ou le prochain match.
     Si le match a une image (affiche, photo), elle passe en fond, assombrie pour garder le score lisible. --}}
@props(['match', 'titre' => null])
@php
    $s = $match->statut?->value ?? $match->statut;
    $joue = in_array($s, ['termine', 'encours']) && $match->score_domicile !== null;
    $finale = $match->estFinale();
    [$phase, $precision] = $match->libellesPhase();
@endphp
<div {{ $attributes->merge(['class' => 'relative isolate overflow-hidden rounded-2xl bg-ms-navy text-white'.($finale ? ' ring-4 ring-[#D9AE3A]' : '')]) }}>
    @if ($match->image)
        <img src="{{ asset('storage/'.$match->image) }}" alt="" class="absolute inset-0 -z-10 size-full object-cover" loading="lazy" decoding="async">
        <div class="absolute inset-0 -z-10 bg-gradient-to-b from-ms-navy/70 via-ms-navy/80 to-ms-navy" aria-hidden="true"></div>
    @endif
    <div class="flex items-center justify-between gap-3 px-5 pt-4 text-sm">
        <span class="inline-flex min-w-0 items-center gap-2">
            <span class="truncate rounded-full px-3 py-1 font-bold {{ $finale ? 'ms-or-fonce' : 'bg-white/10 text-white' }}">{{ $titre ?? $phase }}</span>
            @if (! $titre && $precision)<span class="hidden truncate text-white/60 sm:inline">{{ $precision }}</span>@endif
            @if ($match->finaleProche() && $s === 'planifie' && $match->compteARebours())
                <span class="shrink-0 rounded-full bg-ms-jaune px-2 py-0.5 text-xs font-bold text-ms-navy">{{ $match->compteARebours() }}</span>
            @endif
        </span>
        <x-ms.statut-match :match="$match" class="{{ $s === 'planifie' ? '!text-ms-jaune' : '' }} {{ $s === 'termine' ? '!text-white/70' : '' }}" />
    </div>
    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 py-6 sm:gap-6 sm:px-8">
        @foreach ([$match->equipeDomicile, null, $match->equipeExterieur] as $i => $eq)
            @if ($i === 1)
                <div class="text-center">
                    @if ($joue)
                        <p class="ms-score text-5xl leading-none text-ms-jaune sm:text-6xl">{{ $match->score_domicile }}<span class="mx-1 text-white/40">-</span>{{ $match->score_exterieur }}</p>
                        @if ($match->forfait)
                            <p class="mt-1 text-xs font-bold text-ms-jaune sm:text-sm">{{ $match->texteForfait() }}</p>
                        @elseif ($match->texteTirsAuBut())
                            <p class="mt-1 text-xs font-semibold text-white/90 sm:text-sm">Fin du match · {{ $match->texteTirsAuBut() }}</p>
                        @endif
                        @if ($match->date_planifie)
                            <p class="mt-2 text-xs text-white/70 sm:text-sm">{{ ucfirst($match->date_planifie->translatedFormat('l j F')) }} · {{ $match->date_planifie->format('H:i') }}</p>
                        @endif
                    @else
                        <p class="ms-score text-3xl leading-none text-ms-jaune sm:text-5xl">{{ $match->date_planifie?->format('H:i') ?? 'VS' }}</p>
                        @if ($match->date_planifie)
                            <p class="mt-1 text-xs text-white/70 sm:text-sm">{{ ucfirst($match->date_planifie->translatedFormat('l j F')) }}</p>
                        @endif
                    @endif
                </div>
            @else
                <div class="flex min-w-0 flex-col items-center gap-2 text-center">
                    <x-ms.equipe-logo :equipe="$eq" taille="lg" class="ring-2 ring-white/15" />
                    <p class="line-clamp-2 text-sm font-semibold leading-tight sm:text-lg">{{ $eq?->nom ?? 'À déterminer' }}</p>
                </div>
            @endif
        @endforeach
    </div>
    @if ($match->terrain)
        <p class="border-t border-white/10 px-5 py-3 text-center text-sm text-white/70">{{ $match->terrain }}</p>
    @endif
</div>
