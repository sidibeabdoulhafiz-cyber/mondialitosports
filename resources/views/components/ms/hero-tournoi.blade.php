@props(['tournoi', 'complet' => false, 'rubrique' => null])
{{--
    En-tête du tournoi posé sur son image de couverture.
    complet : page d'accueil du tournoi (nom en grand, description, dates, boutons).
    sinon   : bandeau court au-dessus des autres rubriques (nom du tournoi + rubrique).
--}}
@php
    $t = $tournoi;
    $statut = $t?->statut?->value;
    $pastille = ['ouvert' => ['Inscriptions ouvertes', 'bg-ms-jaune text-ms-navy'], 'en_cours' => ['En cours', 'bg-white text-ms-navy'], 'termine' => ['Terminé', 'bg-white/15 text-white']][$statut] ?? null;
    $dates = $t?->date_debut ? $t->date_debut->translatedFormat('j M').($t->date_fin ? ' – '.$t->date_fin->translatedFormat('j M Y') : '') : null;
@endphp
@if ($t)
<section class="relative isolate overflow-hidden bg-ms-navy text-white" aria-label="{{ $t->nom }}">
    @if ($t->photo_couverture)
        <img src="{{ asset('storage/'.$t->photo_couverture) }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" @if ($complet) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        <div class="absolute inset-0 -z-20 bg-[radial-gradient(120%_120%_at_100%_0%,#0C00FF_0%,#000A67_60%)]" aria-hidden="true"></div>
    @endif
    {{-- Voile : le texte reste lisible quelle que soit la photo --}}
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ms-navy via-ms-navy/75 to-ms-navy/20" aria-hidden="true"></div>

    @if ($complet)
        <div class="mx-auto flex min-h-[19rem] max-w-6xl flex-col justify-end px-4 pb-7 pt-16 sm:min-h-[24rem] sm:px-6 sm:pb-10 lg:min-h-[28rem]">
            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                @if ($pastille)<span class="rounded-full px-3 py-1 {{ $pastille[1] }}">{{ $pastille[0] }}</span>@endif
                @if ($dates)<span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">{{ $dates }}</span>@endif
                @if ($t->ville)<span class="rounded-full bg-white/15 px-3 py-1 backdrop-blur">{{ $t->ville->nom }}</span>@endif
            </div>
            <div class="mt-4 flex items-end gap-4">
                @if ($t->logo)
                    <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="size-16 shrink-0 rounded-2xl bg-white object-cover ring-2 ring-white/30 sm:size-20">
                @endif
                <h1 class="ms-titre min-w-0 text-[clamp(2.1rem,8vw,4.25rem)] leading-[0.95] text-white [overflow-wrap:anywhere]">{{ $t->nom }}</h1>
            </div>
            @if ($t->description)
                <p class="mt-3 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg">{{ $t->description }}</p>
            @endif
            <p class="mt-2 text-xs text-white/60">{{ $t->est_mondialito ? 'Organisé par Mondialito Sports' : 'Géré par Mondialito Sports pour '.$t->organise_par }}</p>
            @if (($statut === 'ouvert' && \App\Support\Acces::voitInscription()) || $t->reglement_pdf)
                <div class="mt-5 grid gap-2 sm:flex sm:flex-wrap">
                    @if ($statut === 'ouvert' && \App\Support\Acces::voitInscription())
                        <a href="{{ route('tournois.inscription', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-6 font-bold text-ms-navy hover:brightness-95">Inscrire mon équipe</a>
                    @endif
                    @if ($t->reglement_pdf)
                        <a href="{{ asset('storage/'.$t->reglement_pdf) }}" download="Reglement-{{ \Illuminate\Support\Str::slug($t->nom) }}.pdf" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full px-6 font-semibold ring-1 ring-white/40 hover:bg-white/10">Règlement (PDF)</a>
                    @endif
                </div>
            @endif
        </div>
    @else
        <div class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-4 sm:px-6 sm:py-5">
            @if ($t->logo)
                <img src="{{ asset('storage/'.$t->logo) }}" alt="" class="size-10 shrink-0 rounded-xl bg-white object-cover">
            @endif
            <div class="min-w-0">
                <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-titre block truncate text-lg leading-tight text-white hover:text-ms-jaune sm:text-xl">{{ $t->nom }}</a>
                <p class="truncate text-xs text-white/70">{{ collect([$rubrique, $dates, $t->ville?->nom])->filter()->implode(' · ') }}</p>
            </div>
        </div>
    @endif
</section>
@endif
