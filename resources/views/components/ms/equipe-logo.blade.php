{{--
    Logo d'équipe, ou ses initiales sur une pastille de couleur stable (calculée à partir du nom).
    Grands formats (lg, xl) : le cadre du thème de l'édition est posé autour, s'il y en a un (ThemeTournoi).
--}}
@props(['equipe' => null, 'taille' => 'md', 'cadre' => true])
@php
    $tailles = ['sm' => 'size-6 text-[10px]', 'md' => 'size-8 text-xs', 'lg' => 'size-12 text-base', 'xl' => 'size-16 text-xl'];
    $cls = $tailles[$taille] ?? $tailles['md'];
    $nom = $equipe?->nom ?? '?';
    $initiales = collect(preg_split('/[\s\-]+/u', trim(preg_replace('/^(FC|AS|ASC|US|ES|JS|SC)\s+/iu', '', $nom))))
        ->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('') ?: '?';
    $teintes = [['#E8EBFF', '#000A67'], ['#FFF9B8', '#3D3A00'], ['#DDF3FF', '#00466B'], ['#EDE7FF', '#3B1F8F'], ['#E3F6EC', '#11553A'], ['#FFE8DE', '#7A2A0A']];
    [$fond, $encre] = $teintes[crc32($nom) % count($teintes)];
    $theme = $cadre && in_array($taille, ['lg', 'xl'], true) ? \App\Models\ThemeTournoi::pourTournoi($equipe?->tournoi_id) : null;
    $urlCadre = $theme?->url('cadre_logo');
@endphp
@if ($urlCadre)<span class="relative inline-grid shrink-0 place-items-center">@endif
@if ($equipe?->logo)
    <img src="{{ asset('storage/'.$equipe->logo) }}" alt="" loading="lazy" {{ $attributes->merge(['class' => "$cls shrink-0 rounded-full object-cover bg-white ring-1 ring-ms-ligne"]) }}>
@else
    <span aria-hidden="true" {{ $attributes->merge(['class' => "$cls shrink-0 rounded-full grid place-items-center font-bold"]) }} style="background: {{ $fond }}; color: {{ $encre }}">{{ $initiales }}</span>
@endif
@if ($urlCadre)
    <img src="{{ $urlCadre }}" alt="" aria-hidden="true" loading="lazy" class="pointer-events-none absolute max-w-none" style="inset: -{{ $theme->cadre_marge }}%; width: calc(100% + {{ 2 * $theme->cadre_marge }}%); height: calc(100% + {{ 2 * $theme->cadre_marge }}%)">
</span>
@endif
