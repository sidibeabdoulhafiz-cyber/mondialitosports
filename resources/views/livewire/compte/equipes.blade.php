<div>
    <x-espace.entete titre="Mon équipe et licences" sous-titre="Vos joueurs, leurs licences et l’inscription de votre équipe." />

    @if (\App\Models\Equipe::where('president_id', auth()->id())->whereHas('tournoi', fn ($t) => $t->publics())->exists())
        <p class="mb-4 flex flex-wrap gap-x-4 gap-y-1 text-sm">
            <a href="{{ route('carrieres.president', auth()->id()) }}" wire:navigate class="ms-lien font-semibold">Mon bilan de président (tous les tournois)</a>
            <a href="{{ route('carrieres') }}" wire:navigate class="ms-lien">Statistiques et carrières</a>
        </p>
    @endif

    {{-- Équipes --}}
    <section aria-labelledby="t-equipes" class="space-y-3">
        <h2 id="t-equipes" class="sr-only">Mes équipes</h2>
        @forelse ($equipes as $e)
            @php $p = $e->paiements->sortByDesc('id')->first(); @endphp
            <article wire:key="e-{{ $e->id }}" class="rounded-3xl bg-white p-4 ring-1 ring-ms-ligne sm:p-5">
                <div class="flex items-center gap-4">
                    <x-ms.equipe-logo :equipe="$e" taille="lg" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-lg font-bold">{{ $e->nom }}</p>
                        <p class="truncate text-sm text-ms-gris">{{ $e->tournoi?->nom }}</p>
                    </div>
                    <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ ['approuve' => 'bg-green-100 text-green-800', 'en_attente' => 'bg-ms-jaune/60 text-ms-navy', 'rejete' => 'bg-red-100 text-red-800', 'disqualifiee' => 'bg-gray-200 text-gray-700'][$e->statut?->value] ?? '' }}">{{ $e->statut_label }}</span>
                </div>
                @if ($e->statut?->value === 'approuve')
                    @php $pct = $e->joueurs_count ? round($e->licences_count / $e->joueurs_count * 100) : 0; @endphp
                    <div class="mt-4">
                        <div class="flex justify-between text-sm"><span>Joueurs licenciés</span><span class="font-bold">{{ $e->licences_count }} / {{ $e->joueurs_count }}</span></div>
                        <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-[#F3F5FC]" role="presentation"><div class="h-full rounded-full bg-ms-bleu" style="width: {{ $pct }}%"></div></div>
                    </div>
                @endif
                {{-- Accès direct aux trois onglets de l'équipe --}}
                @if (in_array($e->statut?->value, ['approuve', 'en_attente'], true) && $e->tournoi)
                    <div class="mt-4 grid grid-cols-3 gap-2">
                        @foreach ([['compte.effectif', 'Joueurs', $e->joueurs_count], ['compte.licences', 'Licences', $e->licences_count], ['compte.regles', 'Règles', null]] as [$r, $l, $n])
                            <a href="{{ route($r, $e) }}" wire:navigate class="ms-focus flex min-h-16 flex-col items-center justify-center rounded-2xl bg-[#F3F5FC] px-2 text-center hover:bg-ms-ciel">
                                @if ($n !== null)<span class="ms-score text-2xl leading-none">{{ $n }}</span>@endif
                                <span class="mt-0.5 text-sm font-bold">{{ $l }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
                <div class="mt-3 flex flex-wrap gap-2">
                    @if ($p && in_array($p->statut->value, ['en_attente', 'refuse', 'en_verification'], true))
                        <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full bg-ms-bleu px-4 text-sm font-bold text-white hover:bg-ms-navy">
                            {{ $p->peutRecevoirJustificatif() ? 'Payer l’inscription' : 'Suivre le paiement' }}
                        </a>
                    @endif
                    @if ($e->tournoi)
                        <a href="{{ route('tournois.show', $e->tournoi) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">Page du tournoi</a>
                    @endif
                </div>
            </article>
        @empty
            <x-espace.vide titre="Vous ne présidez aucune équipe">Inscrivez une équipe à un tournoi ouvert pour la gérer ici.</x-espace.vide>
        @endforelse

        @foreach ($ouverts as $t)
            <a href="{{ route('compte.inscription', $t) }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 rounded-3xl bg-ms-jaune px-5 py-4 font-bold text-ms-navy hover:brightness-95">
                Inscrire une équipe : {{ $t->nom }}
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        @endforeach
    </section>

    {{-- Licences --}}
    @if ($equipes->isNotEmpty())
        <section aria-labelledby="t-licences" class="mt-10">
            <h2 id="t-licences" class="ms-titre mb-3 text-2xl">Licences de mes joueurs</h2>
            <x-espace.outils placeholder="Nom du joueur, numéro de licence…" :nb-masques="count($masques)" />
            <div class="space-y-2" wire:loading.class="opacity-60" wire:target="recherche, voirMasques">
                @forelse ($licences as $l)
                    @php $masque = in_array($l->id, $masques, true); $valide = $l->statut->value === 'active' && (! $l->expire_at || $l->expire_at->isFuture()); @endphp
                    <article wire:key="l-{{ $l->id }}" class="flex items-center gap-3 rounded-2xl bg-white p-3 ring-1 ring-ms-ligne {{ $masque ? 'opacity-60' : '' }}">
                        @if ($l->photoAffichee())
                            <img src="{{ asset('storage/'.$l->photoAffichee()) }}" alt="" class="size-12 shrink-0 rounded-xl object-cover">
                        @else
                            <span class="ms-titre grid size-12 shrink-0 place-items-center rounded-xl bg-ms-ciel text-ms-bleu" aria-hidden="true">{{ mb_substr($l->joueur?->prenom ?? '', 0, 1) }}{{ mb_substr($l->joueur?->nom ?? '', 0, 1) }}</span>
                        @endif
                        <a href="{{ route('licences.show', $l->numero_licence) }}" wire:navigate class="ms-focus min-w-0 flex-1 rounded-lg">
                            <span class="block truncate font-bold">{{ $l->joueur?->prenom }} {{ $l->joueur?->nom }}</span>
                            <span class="block truncate text-xs text-ms-gris"><span class="font-mono">{{ $l->numero_licence }}</span> · {{ $l->equipe?->nom }} · {{ $l->est_gratuit ? 'offerte' : 'payée' }}</span>
                        </a>
                        <span class="hidden shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold sm:inline {{ $valide ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $valide ? 'Valide' : 'Expirée' }}</span>
                        <x-espace.bouton-masquer :id="$l->id" :masque="$masque" />
                    </article>
                @empty
                    <x-espace.vide titre="{{ $recherche !== '' ? 'Aucune licence ne correspond' : 'Aucune licence pour le moment' }}" />
                @endforelse
            </div>
            <div class="mt-6">{{ $licences->links(data: ['scrollTo' => '#t-licences']) }}</div>
        </section>
    @endif
</div>
