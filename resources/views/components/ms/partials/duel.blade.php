{{-- Un duel du tableau final (équipe 1 / équipe 2, score, vainqueur mis en avant) --}}
@php
    $compact = $compact ?? false;
    $f = $c?->fixture;
    $s = $f?->statut?->value ?? $f?->statut;
    $joue = $f && in_array($s, ['termine', 'encours']) && $f->score_domicile !== null;
    // Le score du match suit l'ordre domicile/extérieur : on le remet dans l'ordre du duel
    $sc = fn ($eq) => ! $joue || ! $eq ? null : ($f->equipe_domicile_id === $eq->id ? $f->score_domicile : ($f->equipe_exterieur_id === $eq->id ? $f->score_exterieur : null));
@endphp
<div class="ms-carte {{ $s === 'encours' ? 'ring-2 ring-ms-jaune border-transparent' : '' }}">
    @foreach ([$c?->equipe1, $c?->equipe2] as $eq)
        @php
            $gagnant = $c?->gagnant_id && $eq && $c->gagnant_id === $eq->id;
            $perdant = $c?->gagnant_id && $eq && ! $gagnant;
        @endphp
        <div class="flex items-center gap-2.5 px-3 {{ $compact ? 'py-2' : 'py-2.5' }} {{ ! $loop->last ? 'border-b border-ms-ligne/70' : '' }} {{ $perdant ? 'opacity-50' : '' }}">
            <x-ms.equipe-logo :equipe="$eq" taille="sm" />
            <span class="min-w-0 flex-1 truncate text-sm {{ $gagnant ? 'font-bold' : 'font-medium' }} {{ $eq ? '' : 'italic text-ms-gris' }}">{{ $eq?->nom ?? ($c?->gagnant_id && ! $c?->fixture_id ? 'Exempt' : 'À déterminer') }}</span>
            @if ($joue)
                <span class="ms-score min-w-7 rounded px-1.5 text-center text-xl leading-snug {{ $gagnant ? 'bg-ms-navy text-ms-jaune' : 'bg-ms-fond' }}">{{ $sc($eq) }}</span>
            @elseif ($gagnant)
                <span class="text-xs font-bold text-ms-navy">Qualifié</span>
            @endif
        </div>
    @endforeach
    @if (! $joue && $f?->date_planifie)
        <p class="border-t border-ms-ligne/70 px-3 py-1.5 text-xs text-ms-gris">
            @if ($s === 'reporte') <span class="font-semibold text-orange-700">Reporté</span> · @endif
            {{ ucfirst($f->date_planifie->translatedFormat('D j M')) }} à {{ $f->date_planifie->format('H:i') }}
        </p>
    @elseif ($f?->forfait)
        <p class="border-t border-ms-ligne/70 px-3 py-1.5 text-xs font-semibold text-red-700">{{ $f->texteForfait() }}</p>
    @elseif ($f?->texteTirsAuBut())
        <p class="border-t border-ms-ligne/70 px-3 py-1.5 text-xs font-semibold text-ms-gris">Fin du match · {{ $f->texteTirsAuBut() }}</p>
    @elseif ($s === 'encours')
        <p class="flex items-center gap-1.5 border-t border-ms-ligne/70 px-3 py-1.5 text-xs font-bold"><span class="ms-direct-point size-1.5 rounded-full bg-ms-direct"></span>En direct</p>
    @endif
</div>
