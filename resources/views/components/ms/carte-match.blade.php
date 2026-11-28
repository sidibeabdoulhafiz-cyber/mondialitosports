{{--
    Carte de match lisible sur téléphone : les deux équipes l'une sous l'autre, le score à droite
    (comme les applis de résultats). Vainqueur en gras, perdant atténué.
--}}
@props(['match', 'contexte' => true, 'lien' => true])
@php
    $s = $match->statut?->value ?? $match->statut;
    $joue = in_array($s, ['termine', 'encours']) && $match->score_domicile !== null;
    $dom = $match->equipeDomicile; $ext = $match->equipeExterieur;
    $gD = $joue && $s === 'termine' && $match->score_domicile > $match->score_exterieur;
    $gE = $joue && $s === 'termine' && $match->score_exterieur > $match->score_domicile;
    $etiquette = $match->poule?->nom ?? $match->phase?->nom;
    $date = $match->date_planifie;
@endphp
<article {{ $attributes->merge(['class' => 'ms-carte group relative overflow-hidden '.($s === 'encours' ? 'ring-2 ring-ms-jaune border-transparent' : '')]) }}>
    @if ($match->image)
        <div class="aspect-[21/9] overflow-hidden bg-ms-navy">
            <img src="{{ asset('storage/'.$match->image) }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
        </div>
    @endif
    @if ($contexte)
        <header class="flex items-center justify-between gap-3 border-b border-ms-ligne/70 px-4 py-2">
            <p class="truncate text-xs text-ms-gris">
                @if ($etiquette)<span class="font-semibold text-ms-navy">{{ $etiquette }}</span>@endif
                @if ($match->terrain)<span class="hidden sm:inline"> — {{ $match->terrain }}</span>@endif
            </p>
            <x-ms.statut-match :match="$match" class="shrink-0" />
        </header>
    @endif

    <div class="grid grid-cols-[1fr_auto] items-center gap-x-3 px-4 py-3">
        @foreach ([[$dom, $match->score_domicile, $gD, $gE], [$ext, $match->score_exterieur, $gE, $gD]] as [$eq, $score, $gagne, $perd])
            <div class="flex min-w-0 items-center gap-3 py-1 {{ $perd ? 'opacity-55' : '' }}">
                <x-ms.equipe-logo :equipe="$eq" />
                <span class="truncate text-[15px] {{ $gagne ? 'font-bold' : 'font-medium' }}">{{ $eq?->nom ?? 'À déterminer' }}</span>
            </div>
            <div class="text-right">
                @if ($joue)
                    <span class="ms-score inline-block min-w-9 rounded-md px-2 text-center text-[28px] leading-[1.15] {{ $s === 'encours' ? 'bg-ms-jaune text-ms-navy' : ($gagne ? 'bg-ms-navy text-ms-jaune' : 'bg-ms-fond text-ms-navy') }}">{{ $score }}</span>
                @endif
            </div>
        @endforeach
    </div>

    @if (! $joue)
        <footer class="-mt-1 flex items-start gap-2 px-4 pb-3 text-sm text-ms-gris">
            <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
            <span class="min-w-0">
                @if ($date)
                    <span class="whitespace-nowrap"><span class="font-semibold text-ms-navy">{{ ucfirst($date->translatedFormat('D j M')) }}</span> à {{ $date->format('H:i') }}</span>
                @else
                    <span>Date à confirmer</span>
                @endif
                @if ($match->terrain)<span class="block truncate sm:hidden">{{ $match->terrain }}</span>@endif
            </span>
        </footer>
    @endif
    @if ($lien && $match->tournoi_id)
        <a href="{{ route('tournois.match', [$match->relationLoaded('tournoi') ? $match->tournoi->slug : \App\Models\Tournoi::slugDe($match->tournoi_id), $match->id]) }}" wire:navigate class="ms-focus absolute inset-0 rounded-[inherit]" aria-label="Détails du match {{ $dom?->nom ?? '?' }} – {{ $ext?->nom ?? '?' }}"></a>
    @endif
</article>
