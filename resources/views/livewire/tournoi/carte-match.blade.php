{{-- resources/views/livewire/public/tournois/carte-match.blade.php --}}
{{-- Utilisable partout : @livewire('public.tournois.carte-match', ['match' => $match]) --}}

@php
    $estTermine = $match->statut === 'termine';
    $estLive    = $match->statut === 'encours';
    $estPlanifie= $match->statut === 'planifie';
@endphp

<div class="bg-white border border-gray-100 rounded-xl overflow-hidden
            hover:shadow-md transition-shadow duration-200">

    {{-- ── BANDEAU PHASE/POULE ── --}}
    <div class="px-4 py-2 flex items-center justify-between"
         style="background: #000A67;">
        <span class="text-[10px] font-bold tracking-[0.2em] uppercase text-white/60">
            {{ $match->phase?->nom ?? '-' }}
            @if($match->poule) · {{ $match->poule->nom }} @endif
        </span>

        {{-- Badge statut --}}
        @if($estLive)
            <span class="flex items-center gap-1.5 text-[10px] font-bold
                         tracking-widest uppercase text-green-400">
                <span class="w-1.5 h-1.5 rounded-full bg-green-400 animate-pulse"></span>
                Live
            </span>
        @elseif($estTermine)
            <span class="text-[10px] font-bold tracking-widest uppercase text-white/30">
                FT
            </span>
        @else
            <span class="text-[10px] font-bold tracking-widest uppercase text-[#FEF503]">
                {{ \Carbon\Carbon::parse($match->date_planifie)->format('d/m') }}
            </span>
        @endif
    </div>

    {{-- ── CORPS DU MATCH ── --}}
    <div class="px-4 py-5 grid grid-cols-3 items-center gap-3">

        {{-- Équipe domicile --}}
        <div class="flex flex-col items-center gap-2 text-center">
            {{-- Logo --}}
            @if($match->equipeDomicile?->logo)
                <img src="{{ asset('storage/'.$match->equipeDomicile->logo) }}"
                     class="w-12 h-12 rounded-lg object-cover border border-gray-100">
            @else
                <div class="w-12 h-12 rounded-lg flex items-center justify-center
                            font-black text-sm"
                     style="background: #000A67; color: #FEF503;">
                    {{ strtoupper(substr($match->equipeDomicile?->nom ?? 'A', 0, 2)) }}
                </div>
            @endif
            <span class="text-xs font-semibold text-gray-800 leading-tight line-clamp-2">
                {{ $match->equipeDomicile?->nom ?? 'Équipe A' }}
            </span>
        </div>

        {{-- Score / Heure --}}
        <div class="flex flex-col items-center justify-center">
            @if($estTermine || $estLive)
                <div class="flex items-center gap-2">
                    <span class="text-3xl font-black leading-none
                                 {{ $estLive ? 'text-[#0C00FF]' : 'text-gray-900' }}">
                        {{ $match->score_domicile ?? 0 }}
                    </span>
                    <span class="text-gray-300 font-light text-xl">-</span>
                    <span class="text-3xl font-black leading-none
                                 {{ $estLive ? 'text-[#0C00FF]' : 'text-gray-900' }}">
                        {{ $match->score_exterieur ?? 0 }}
                    </span>
                </div>
                <span class="text-[10px] font-bold tracking-wider uppercase mt-1
                             {{ $estLive ? 'text-green-500' : 'text-gray-400' }}">
                    {{ $estLive ? 'En cours' : 'Terminé' }}
                </span>
            @else
                <span class="text-2xl font-black text-[#000A67] tracking-wider">
                    {{ \Carbon\Carbon::parse($match->date_planifie)->format('H\hi') }}
                </span>
                <span class="text-[10px] text-gray-400 font-medium mt-1 uppercase tracking-wide">
                    {{ $match->terrain ?? 'Lieu à définir' }}
                </span>
            @endif
        </div>

        {{-- Équipe extérieure --}}
        <div class="flex flex-col items-center gap-2 text-center">
            @if($match->equipeExterieur?->logo)
                <img src="{{ asset('storage/'.$match->equipeExterieur->logo) }}"
                     class="w-12 h-12 rounded-lg object-cover border border-gray-100">
            @else
                <div class="w-12 h-12 rounded-lg flex items-center justify-center
                            font-black text-sm"
                     style="background: #000A67; color: #FEF503;">
                    {{ strtoupper(substr($match->equipeExterieur?->nom ?? 'B', 0, 2)) }}
                </div>
            @endif
            <span class="text-xs font-semibold text-gray-800 leading-tight line-clamp-2">
                {{ $match->equipeExterieur?->nom ?? 'Équipe B' }}
            </span>
        </div>

    </div>

    {{-- ── FOOTER CARTE ── --}}
    @if($match->arbitre)
    <div class="px-4 pb-3 flex items-center justify-center gap-1.5">
        <span class="text-[10px] text-gray-400">⚖️ Arbitre :</span>
        <span class="text-[10px] font-semibold text-gray-500">
            {{ $match->arbitre->prenom }} {{ $match->arbitre->nom }}
        </span>
    </div>
    @endif
</div>