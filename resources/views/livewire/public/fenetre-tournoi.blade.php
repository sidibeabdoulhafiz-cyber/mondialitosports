<div @if ($tournoi && $direct) wire:poll.30s.visible @endif>
    @if ($tournoi)
        @php $compact = $format === 'compact'; @endphp
        <section class="overflow-hidden rounded-3xl bg-white text-ms-navy shadow-[0_20px_60px_-25px_rgba(0,10,103,.45)] ring-1 ring-ms-ligne" aria-labelledby="fenetre-titre">
            <header class="flex items-start justify-between gap-3 px-5 pt-5">
                <div class="min-w-0">
                    <p class="flex items-center gap-2 text-xs font-semibold {{ $direct ? 'text-ms-direct' : 'text-ms-bleu' }}">
                        <span class="{{ $direct ? 'ms-direct-point bg-ms-direct' : 'bg-ms-bleu' }} size-2 rounded-full" aria-hidden="true"></span>
                        {{ $direct ? 'Match en direct' : ($tournoi->statut?->value === 'ouvert' ? 'Inscriptions ouvertes' : 'Tournoi en cours') }}
                    </p>
                    <h2 id="fenetre-titre" class="ms-titre mt-1 truncate text-2xl">{{ $tournoi->nom }}</h2>
                    <p class="text-sm text-ms-gris">
                        @if ($etape) {{ $etape->nom }} @endif
                        @if ($matchsRestants) · {{ $matchsRestants }} match{{ $matchsRestants > 1 ? 's' : '' }} à jouer @endif
                    </p>
                </div>
                <x-partage :url="route('tournois.show', $tournoi)" :titre="$tournoi->nom" texte="Suivez le tournoi en direct" libelle="" class="shrink-0" />
            </header>

            @if ($match)
                <a href="{{ route('tournois.show', $tournoi) }}" wire:navigate class="ms-focus mx-3 mt-4 block rounded-2xl bg-ms-navy p-4 text-white transition hover:bg-[#000d85]">
                    <div class="flex items-center justify-between text-xs text-white/70">
                        <span>{{ $match->poule?->nom ?? $match->phase?->nom }}</span>
                        <x-ms.statut-match :match="$match" class="{{ ($match->statut?->value ?? '') === 'planifie' ? '!text-ms-jaune' : '' }} {{ ($match->statut?->value ?? '') === 'termine' ? '!text-white/70' : '' }}" />
                    </div>
                    <div class="mt-3 grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                        @foreach ([$match->equipeDomicile, null, $match->equipeExterieur] as $i => $eq)
                            @if ($i === 1)
                                @if (in_array($match->statut?->value, ['encours', 'termine']) && $match->score_domicile !== null)
                                    <p class="ms-score px-1 text-4xl leading-none text-ms-jaune">{{ $match->score_domicile }}<span class="text-white/40">-</span>{{ $match->score_exterieur }}</p>
                                @else
                                    <p class="text-center leading-tight">
                                        <span class="ms-score block text-2xl text-ms-jaune">{{ $match->date_planifie?->format('H:i') }}</span>
                                        <span class="text-xs text-white/70">{{ $match->date_planifie?->isToday() ? 'Aujourd’hui' : ucfirst((string) $match->date_planifie?->translatedFormat('D j M')) }}</span>
                                    </p>
                                @endif
                            @else
                                <div class="flex min-w-0 flex-col items-center gap-1.5 text-center">
                                    <x-ms.equipe-logo :equipe="$eq" taille="md" />
                                    <span class="line-clamp-2 text-xs font-semibold leading-tight sm:text-sm">{{ $eq?->nom ?? 'À déterminer' }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </a>
            @endif

            @if ($enCourse->isNotEmpty() && ! $compact)
                <div class="px-5 pt-4">
                    <p class="text-xs font-semibold text-ms-gris">Encore en course</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($enCourse as $eq)
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-ms-fond py-1 pl-1 pr-2.5 text-xs font-medium">
                                <x-ms.equipe-logo :equipe="$eq" taille="sm" />{{ $eq->nom }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($tournoi->statut?->value === 'ouvert' && \App\Support\Acces::voitInscription())
                <a href="{{ route('tournois.inscription', $tournoi) }}" wire:navigate class="ms-focus mx-5 mt-4 flex justify-center rounded-full bg-ms-jaune px-4 py-3 text-sm font-bold text-ms-navy hover:brightness-95">Inscrire mon équipe</a>
            @endif
            <nav class="mt-4 grid grid-cols-3 border-t border-ms-ligne text-center text-sm font-semibold" aria-label="Raccourcis du tournoi">
                <a href="{{ route('tournois.matchs', $tournoi) }}" wire:navigate class="ms-focus py-3.5 hover:bg-ms-fond">Matchs</a>
                <a href="{{ route('tournois.classements', $tournoi) }}" wire:navigate class="ms-focus border-x border-ms-ligne py-3.5 hover:bg-ms-fond">Classements</a>
                <a href="{{ route('tournois.phase-finale', $tournoi) }}" wire:navigate class="ms-focus py-3.5 hover:bg-ms-fond">Tableau final</a>
            </nav>
        </section>
    @endif
</div>
