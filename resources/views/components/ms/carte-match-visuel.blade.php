{{--
    Carte de match illustrée (accueil du tournoi) : la photo du match en grand, l'état en pastille, le score ou
    l'heure et les équipes posés dessus. Sans photo : les deux écussons face à face sur fond du tournoi.
--}}
@props(['match', 'tournoi'])
@php
    $m = $match;
    $s = $m->statut?->value ?? $m->statut;
    $image = $m->photo_vedette ?: $m->image;
    $joue = in_array($s, ['termine', 'encours'], true) && $m->score_domicile !== null;
    [$etiquette, $couleur] = match ($s) {
        'encours' => ['En direct', 'bg-ms-direct text-white'],
        'termine' => ['Résultat', 'bg-white text-ms-navy'],
        'reporte' => ['Reporté', 'bg-white text-ms-navy'],
        default => ['À venir', 'bg-ms-jaune text-ms-navy'],
    };
    $dom = $m->equipeDomicile?->nom ?? 'À désigner';
    $ext = $m->equipeExterieur?->nom ?? 'À désigner';
    $phase = $m->libellesPhase()[0] ?? null;
@endphp
<a href="{{ route('tournois.match', [$tournoi, $m]) }}" wire:navigate
    {{ $attributes->merge(['class' => 'ms-focus group relative isolate flex aspect-[4/5] flex-col overflow-hidden rounded-2xl bg-ms-navy p-2.5 text-white shadow-[0_10px_30px_-18px_rgba(0,10,103,.7)] sm:aspect-[3/4] sm:p-3']) }}>
    @if ($image)
        <img src="{{ asset('storage/'.$image) }}" alt="" class="absolute inset-0 -z-20 size-full object-cover transition duration-500 group-hover:scale-[1.04]" loading="lazy" decoding="async">
    @else
        <div class="absolute inset-0 -z-20 bg-[radial-gradient(120%_90%_at_50%_0%,#0C00FF_0%,#000A67_70%)]" aria-hidden="true"></div>
    @endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ms-navy via-ms-navy/45 to-transparent" aria-hidden="true"></div>

    <span class="inline-flex items-center gap-1.5 self-start rounded-full px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide {{ $couleur }}">
        @if ($s === 'encours')<span class="size-1.5 animate-pulse rounded-full bg-white" aria-hidden="true"></span>@endif
        {{ $etiquette }}
    </span>

    {{-- Sans photo : les deux écussons face à face (plus petits et plus bas pour un match à venir) --}}
    <div class="flex min-h-0 flex-1 justify-center gap-2 {{ $joue ? 'items-center' : 'items-end pb-2' }}" aria-hidden="true">
        @unless ($image)
            <x-ms.equipe-logo :equipe="$m->equipeDomicile" :taille="$joue ? 'lg' : 'md'" class="{{ $joue ? 'ring-4' : 'size-10 ring-2' }} ring-white/10" />
            <x-ms.symbole-vs :tournoi-id="$m->tournoi_id" class="{{ $joue ? '' : 'mb-2' }}" taille="size-6" />
            <x-ms.equipe-logo :equipe="$m->equipeExterieur" :taille="$joue ? 'lg' : 'md'" class="{{ $joue ? 'ring-4' : 'size-10 ring-2' }} ring-white/10" />
        @endunless
    </div>

    <div class="px-0.5">
        @if ($joue)
            <p class="ms-score text-2xl leading-none text-ms-jaune sm:text-3xl">{{ $m->score_domicile }} – {{ $m->score_exterieur }}</p>
            @if ($tab = $m->texteTirsAuBut())<p class="mt-0.5 text-[11px] text-white/75">{{ $tab }}</p>@endif
        @elseif ($m->date_planifie)
            <p class="ms-score text-2xl leading-none sm:text-3xl">{{ $m->date_planifie->format('H:i') }}</p>
            <p class="mt-0.5 text-[11px] font-semibold text-white/75">{{ ucfirst($m->date_planifie->translatedFormat('D j M')) }}</p>
        @endif
        <p class="mt-1.5 line-clamp-2 text-[13px] font-bold uppercase leading-tight tracking-wide sm:text-sm">{{ $dom }} <span class="text-white/55">–</span> {{ $ext }}</p>
        @if ($phase)<p class="mt-0.5 truncate text-[11px] text-white/65">{{ $phase }}</p>@endif
    </div>
</a>
