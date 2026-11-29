{{-- Bandeau du tournoi du moment sur l'accueil : image de couverture en fond, appel à s'inscrire (inscriptions
     ouvertes) ou à suivre la compétition (en cours, avec le score du moment). --}}
@php
    $ouvert = $t->statut?->value === 'ouvert';
    $fond = $t->photo_couverture ?: $t->logo;
    $places = max(0, (int) $t->max_equipe - (int) $t->equipes_count);
@endphp
<section class="relative isolate overflow-hidden bg-ms-navy text-white" aria-labelledby="titre-promo">
    @if ($fond)
        <img src="{{ asset('storage/'.$fond) }}" alt="" class="absolute inset-0 -z-10 size-full object-cover {{ $t->photo_couverture ? '' : 'scale-110 blur-2xl opacity-60' }}" loading="lazy" decoding="async">
    @else
        <div class="absolute inset-0 -z-10 bg-gradient-to-br from-ms-bleu to-ms-navy" aria-hidden="true"></div>
    @endif
    <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ms-navy via-ms-navy/85 to-ms-navy/30" aria-hidden="true"></div>

    <div class="mx-auto grid max-w-6xl items-center gap-8 px-4 py-10 sm:px-6 sm:py-20 {{ $ouvert ? '' : 'lg:grid-cols-[1fr_440px]' }}">
        <div class="min-w-0 max-w-2xl">
            <p class="inline-flex items-center gap-2 rounded-full bg-ms-jaune px-3 py-1 text-xs font-bold text-ms-navy">
                @unless ($ouvert)<span class="ms-direct-point size-1.5 rounded-full bg-ms-direct" aria-hidden="true"></span>@endunless
                {{ $ouvert ? 'Inscriptions ouvertes' : 'Tournoi en cours' }}
            </p>
            <h2 id="titre-promo" class="ms-titre mt-4 text-[clamp(2rem,7vw,4.5rem)] [overflow-wrap:anywhere]">{{ $t->nom }}</h2>
            <p class="mt-2 text-white/85 sm:text-lg">
                {{ $t->date_debut?->translatedFormat('j F') }} → {{ $t->date_fin?->translatedFormat('j F Y') }} · {{ $t->ville?->nom ?? 'Toumodi' }}
            </p>
            @if ($ouvert)
                <p class="mt-4 max-w-xl text-white/85">
                    Inscrivez votre équipe et payez en ligne avec Wave.
                    @if ($t->max_equipe) {{ $places }} place{{ $places > 1 ? 's' : '' }} restante{{ $places > 1 ? 's' : '' }} sur {{ $t->max_equipe }}.@endif
                    @if ((int) $t->montant_inscription > 0) Inscription : {{ number_format((int) $t->montant_inscription, 0, ',', ' ') }} F CFA.@endif
                </p>
            @else
                <p class="mt-4 max-w-xl text-white/85">Scores en direct, classements et tableau final : suivez la compétition et partagez-la.</p>
            @endif
            <div class="mt-7 grid gap-3 sm:flex sm:flex-wrap">
                @if ($ouvert && \App\Support\Acces::voitInscription())
                    <a href="{{ route('tournois.inscription', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-7 font-bold text-ms-navy hover:brightness-95">Inscrire mon équipe</a>
                    <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full px-6 font-semibold ring-1 ring-white/40 hover:bg-white/10">Découvrir le tournoi</a>
                @else
                    <a href="{{ route('tournois.show', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full bg-ms-jaune px-7 font-bold text-ms-navy hover:brightness-95">Suivre le tournoi</a>
                    <a href="{{ route('tournois.matchs', $t) }}" wire:navigate class="ms-focus inline-flex min-h-12 items-center justify-center rounded-full px-6 font-semibold ring-1 ring-white/40 hover:bg-white/10">Matchs et résultats</a>
                @endif
            </div>
        </div>

        @unless ($ouvert)
            <livewire:public.fenetre-tournoi />
        @endunless
    </div>
</section>
