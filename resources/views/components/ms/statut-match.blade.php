@props(['match'])
@php $s = $match->statut?->value ?? $match->statut; @endphp
@switch($s)
    @case('encours')
        <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1.5 rounded-full bg-ms-jaune px-2 py-0.5 text-xs font-bold text-ms-navy']) }}>
            <span class="ms-direct-point size-1.5 rounded-full bg-ms-direct"></span>En direct
        </span>
        @break
    @case('termine')
        @if ($match->forfait ?? null)
            <span {{ $attributes->merge(['class' => 'rounded-full bg-red-50 px-2 py-0.5 text-xs font-bold text-red-700 ring-1 ring-red-200']) }}>{{ $match->forfait === 'double' ? 'Double forfait' : 'Forfait' }}</span>
        @else
            <span {{ $attributes->merge(['class' => 'text-xs font-semibold text-ms-gris']) }}>Fin du match</span>
        @endif
        @break
    @case('reporte')
        <span {{ $attributes->merge(['class' => 'rounded-full bg-orange-50 px-2 py-0.5 text-xs font-semibold text-orange-700 ring-1 ring-orange-200']) }}>Reporté</span>
        @break
    @case('annule')
        <span {{ $attributes->merge(['class' => 'rounded-full bg-slate-100 px-2 py-0.5 text-xs font-semibold text-slate-500 line-through']) }}>Annulé</span>
        @break
    @default
        <span {{ $attributes->merge(['class' => 'text-xs font-semibold text-ms-bleu']) }}>À venir</span>
@endswitch
