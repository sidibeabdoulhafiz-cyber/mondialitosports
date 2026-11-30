{{--
    Carte de match. En tête : la phase (élément capital) et la date avec l'heure.
    Couleurs de la phase : groupes (clair), élimination directe (bleu nuit), 3e place (bronze), finale (or).
    La finale est toujours dorée ; à l'approche (7 jours) toute la carte passe en or avec un compte à rebours.
--}}
@props(['match', 'contexte' => true, 'lien' => true])
@php
    $s = $match->statut?->value ?? $match->statut;
    $joue = in_array($s, ['termine', 'encours']) && $match->score_domicile !== null;
    $dom = $match->equipeDomicile; $ext = $match->equipeExterieur;
    // Vainqueur au score, ou aux tirs au but pour un match qui exige un vainqueur
    $vainqueur = $joue && $s === 'termine' && method_exists($match, 'vainqueurId') ? $match->vainqueurId() : null;
    $gD = $vainqueur !== null && $vainqueur === (int) $match->equipe_domicile_id;
    $gE = $vainqueur !== null && $vainqueur === (int) $match->equipe_exterieur_id;
    $tab = method_exists($match, 'texteTirsAuBut') ? $match->texteTirsAuBut() : null;
    $niveau = $match->niveauPhase();
    $finale = $niveau === 'finale';
    $proche = $match->finaleProche();
    [$phase, $precision] = $match->libellesPhase();
    $date = $match->date_planifie;
    $bandeau = [
        'groupes' => 'bg-ms-fond text-ms-navy',
        'elimination' => 'bg-ms-navy text-white',
        'medaille' => 'bg-[#8A5A2B] text-white',
        'finale' => 'ms-or-fonce',
    ][$niveau];
@endphp
<article {{ $attributes->merge(['class' => collect([
    'ms-carte group relative overflow-hidden',
    $finale ? 'border-2 ms-bord-or shadow-[0_6px_24px_-12px_rgba(201,151,31,.7)]' : '',
    $proche ? 'ms-or' : '',
    $s === 'encours' ? 'ring-2 ring-ms-jaune' : '',
])->filter()->implode(' ')]) }}>
    @if ($match->image)
        <div class="aspect-[21/9] overflow-hidden bg-ms-navy">
            <img src="{{ asset('storage/'.$match->image) }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">
        </div>
    @endif

    @if ($contexte)
        {{-- Phase et date : ce qu'on cherche en premier --}}
        <header class="flex items-center justify-between gap-3 px-4 py-2.5 {{ $bandeau }}">
            <div class="flex min-w-0 items-center gap-2">
                @if ($finale)
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 3h10v2h3v3a4 4 0 0 1-4 4h-.3A5 5 0 0 1 13 15v2h3v4H8v-4h3v-2a5 5 0 0 1-2.7-3H8a4 4 0 0 1-4-4V5h3V3Zm0 4H6v1a2 2 0 0 0 1 1.7V7Zm10 0v2.7A2 2 0 0 0 18 8V7h-1Z"/></svg>
                @endif
                <p class="min-w-0 truncate">
                    <span class="font-bold {{ $finale ? 'text-base' : 'text-sm' }}">{{ $phase }}</span>
                    @if ($precision)<span class="text-xs opacity-70"> · {{ $precision }}</span>@endif
                </p>
                @if ($proche && $s === 'planifie' && $match->compteARebours())
                    <span class="shrink-0 rounded-full bg-ms-navy px-2 py-0.5 text-[11px] font-bold text-ms-jaune">{{ $match->compteARebours() }}</span>
                @endif
            </div>
            @if ($date)
                <p class="shrink-0 text-right leading-tight">
                    <span class="ms-score block text-lg">{{ $date->format('H:i') }}</span>
                    <span class="block text-[11px] opacity-75">{{ ucfirst($date->translatedFormat('D j M')) }}</span>
                </p>
            @else
                <p class="shrink-0 text-xs opacity-75">Date à confirmer</p>
            @endif
        </header>
    @endif

    <x-ms.date-changee :info="$match->changementDate()" compact />

    <div class="grid grid-cols-[1fr_auto] items-center gap-x-3 px-4 py-3">
        @foreach ([[$dom, $match->score_domicile, $gD, $gE], [$ext, $match->score_exterieur, $gE, $gD]] as [$eq, $score, $gagne, $perd])
            <div class="flex min-w-0 items-center gap-3 py-1 {{ $perd ? 'opacity-55' : '' }}">
                <x-ms.equipe-logo :equipe="$eq" />
                <span class="truncate text-[15px] {{ $gagne ? 'font-bold' : 'font-medium' }}">{{ $eq?->nom ?? 'À déterminer' }}</span>
                @if ($finale && $gagne)
                    <span class="shrink-0 rounded-full bg-ms-navy px-2 py-0.5 text-[11px] font-bold text-ms-jaune">Champion</span>
                @endif
            </div>
            <div class="text-right">
                @if ($joue)
                    <span class="ms-score inline-block min-w-9 rounded-md px-2 text-center text-[26px] leading-[1.2] {{ $s === 'encours' ? 'bg-ms-jaune text-ms-navy' : ($gagne ? 'bg-ms-navy text-ms-jaune' : ($proche || $finale ? 'bg-white/70 text-ms-navy' : 'bg-ms-fond text-ms-navy')) }}">{{ $score }}</span>
                @endif
            </div>
        @endforeach
        @if ($tab)
            <p class="col-span-2 pt-1 text-xs font-semibold text-ms-gris">Fin du match · {{ $tab }}</p>
        @endif
        @if ($match->forfait ?? null)
            <p class="col-span-2 pt-1 text-xs font-semibold text-red-700">{{ $match->texteForfait() }}</p>
        @endif
    </div>

    <footer class="flex items-center justify-between gap-3 border-t px-4 py-2 text-xs {{ $proche ? 'border-ms-navy/15 text-ms-navy/80' : 'border-ms-ligne/70 text-ms-gris' }}">
        <span class="min-w-0 truncate">{{ $match->terrain ?: ' ' }}</span>
        <x-ms.statut-match :match="$match" class="shrink-0" />
    </footer>

    @if ($lien && $match->tournoi_id)
        <a href="{{ route('tournois.match', [$match->relationLoaded('tournoi') ? $match->tournoi->slug : \App\Models\Tournoi::slugDe($match->tournoi_id), $match->id]) }}" wire:navigate class="ms-focus absolute inset-0 rounded-[inherit]" aria-label="{{ $phase }} : {{ $dom?->nom ?? '?' }} – {{ $ext?->nom ?? '?' }}"></a>
    @endif
</article>
