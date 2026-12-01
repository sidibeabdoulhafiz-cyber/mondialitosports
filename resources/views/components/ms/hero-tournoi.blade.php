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
    // Sous le nom du tournoi : dates et ville, en texte simple
    $repere = collect([$dates, $t?->ville?->nom])->filter()->implode(' · ');
@endphp
@if ($t)
<section class="relative isolate overflow-hidden bg-ms-navy text-white" aria-label="{{ $t->nom }}">
    {{-- La photo de couverture n'apparaît que sur l'accueil du tournoi ; les autres rubriques ont un bandeau uni --}}
    @if ($complet && $t->photo_couverture)
        <img src="{{ asset('storage/'.$t->photo_couverture) }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" @if ($complet) fetchpriority="high" @else loading="lazy" @endif decoding="async">
    @else
        <div class="absolute inset-0 -z-20 bg-[radial-gradient(120%_120%_at_100%_0%,#0C00FF_0%,#000A67_60%)]" aria-hidden="true"></div>
    @endif
    {{-- Voile : le texte reste lisible quelle que soit la photo --}}
    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-ms-navy via-ms-navy/75 to-ms-navy/20" aria-hidden="true"></div>

    @if ($complet)
        <div class="mx-auto flex min-h-[19rem] max-w-6xl flex-col justify-end px-4 pb-7 pt-16 sm:min-h-[24rem] sm:px-6 sm:pb-10 lg:min-h-[28rem]">
            @if ($pastille)
                <p><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $pastille[1] }}">{{ $pastille[0] }}</span></p>
            @endif
            <h1 class="ms-titre mt-4 min-w-0 text-[clamp(2.1rem,8vw,4.25rem)] leading-[0.95] text-white [overflow-wrap:anywhere]">{{ $t->nom }}</h1>
            @if ($repere)
                <p class="mt-2 text-base font-semibold text-ms-jaune sm:text-lg">{{ $repere }}</p>
            @endif
            <x-ms.date-changee :info="$t->changementDate()" compact class="mt-3 max-w-xl rounded-2xl" />
            @if ($t->description)
                <p class="mt-3 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg">{{ $t->description }}</p>
            @endif
            {{-- Actions du tournoi : inscription, règlement, et partage (partage natif du téléphone, sinon WhatsApp, Facebook, copie du lien) --}}
            <div class="mt-5 flex flex-wrap items-center gap-2">
                    @if ($statut === 'ouvert' && \App\Support\Acces::voitInscription())
                        <a href="{{ route('tournois.inscription', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-6 font-bold text-ms-navy hover:brightness-95">Inscrire mon équipe</a>
                    @endif
                    @if ($t->reglement_pdf)
                        <a href="{{ asset('storage/'.$t->reglement_pdf) }}" download="Reglement-{{ \Illuminate\Support\Str::slug($t->nom) }}.pdf" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full px-6 font-semibold ring-1 ring-white/40 hover:bg-white/10">Règlement (PDF)</a>
                    @endif
                    <x-partage :url="route('tournois.show', $t)" :titre="$t->nom" texte="Suivez le tournoi en direct : matchs, résultats et classements" theme="sombre" libelle="Partager le tournoi" />
            </div>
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
