{{-- Entre deux équipes : le symbole du thème de l'édition (plus petit que les écussons), sinon « VS ». --}}
@props(['tournoiId' => null, 'taille' => 'size-8'])
@php $url = \App\Models\ThemeTournoi::pourTournoi($tournoiId)?->url('symbole_vs'); @endphp
@if ($url)
    <img src="{{ $url }}" alt="contre" {{ $attributes->merge(['class' => "$taille shrink-0 object-contain"]) }}>
@else
    <span {{ $attributes->merge(['class' => 'ms-titre shrink-0 text-xs text-white/50']) }}>VS</span>
@endif
