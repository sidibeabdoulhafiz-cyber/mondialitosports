<div class="ms-page min-h-[70vh] py-8 sm:py-12">
    <div class="mx-auto max-w-3xl space-y-8 px-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="text-sm text-ms-gris">Bonjour {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }}</p>
                <h1 class="ms-titre text-3xl sm:text-4xl">Mon espace</h1>
            </div>
            <a href="{{ route('profile.edit') }}" wire:navigate class="ms-lien text-sm">Mon profil et mot de passe</a>
        </div>

        @if (session('succes'))
            <p class="rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
        @endif

        @unless (auth()->user()->hasVerifiedEmail())
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-ms-ciel px-5 py-4 ring-1 ring-ms-bleu/15">
                <p class="text-sm"><strong>Confirmez votre adresse e-mail</strong> : cliquez sur le lien reçu à {{ auth()->user()->email }}. Elle sert à recevoir vos billets et à voter.</p>
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button type="submit" class="ms-focus rounded-full bg-white px-4 py-2 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne hover:bg-ms-fond">Renvoyer le lien</button>
                </form>
            </div>
        @endunless
        @if (session('status') === 'verification-link-sent')
            <p class="rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">Un nouveau lien de confirmation vient de partir.</p>
        @endif

        @if (auth()->user()->peutControler())
            <a href="{{ route('billets.controle.index') }}" wire:navigate class="ms-focus flex items-center justify-between gap-3 rounded-2xl bg-ms-navy px-5 py-4 font-semibold text-white hover:bg-ms-bleu">
                Contrôle des billets à l’entrée
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
            </a>
        @endif

        <section aria-labelledby="t-billets">
            <div class="flex items-baseline justify-between gap-3">
                <h2 id="t-billets" class="ms-titre text-2xl">Mes billets</h2>
                <a href="{{ route('billetterie') }}" wire:navigate class="ms-lien text-sm">Billetterie</a>
            </div>
            @forelse ($billets as $b)
                <a href="{{ route('billets.show', $b) }}" wire:navigate wire:key="b-{{ $b->id }}" class="ms-carte ms-focus mt-3 flex items-center gap-4 p-4 hover:ring-ms-bleu/30">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl {{ $b->statut === 'valide' ? 'bg-ms-navy text-white' : 'bg-ms-fond text-ms-gris' }}" aria-hidden="true">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 18h2v2"/></svg>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-semibold">{{ $b->offre?->libelle }}</p>
                        <p class="truncate text-sm text-ms-gris">{{ $b->titulaire }} · {{ $b->numero }}</p>
                    </div>
                    <span class="text-xs font-semibold {{ $b->statut === 'valide' ? 'text-green-700' : 'text-ms-gris' }}">{{ $b->statutLabel() }}</span>
                </a>
            @empty
                <p class="ms-carte mt-3 px-5 py-6 text-sm text-ms-gris">Vos billets apparaîtront ici après validation du paiement.</p>
            @endforelse
        </section>

        <section aria-labelledby="t-equipes">
            <h2 id="t-equipes" class="ms-titre text-2xl">Mes équipes</h2>
            @forelse ($equipes as $e)
                @php $p = $e->paiements->sortByDesc('id')->first(); @endphp
                <article class="ms-carte mt-3 flex flex-wrap items-center gap-4 p-4">
                    <x-ms.equipe-logo :equipe="$e" taille="lg" />
                    <div class="min-w-0 flex-1">
                        <p class="font-bold">{{ $e->nom }}</p>
                        <p class="text-sm text-ms-gris">{{ $e->tournoi?->nom }} · {{ $e->statut_label }}</p>
                        @if ($e->statut?->value === 'approuve')
                            <p class="mt-1 text-sm"><strong>{{ $e->licences_count }}</strong> joueur{{ $e->licences_count > 1 ? 's' : '' }} licencié{{ $e->licences_count > 1 ? 's' : '' }} sur {{ $e->joueurs_count }}</p>
                        @endif
                    </div>
                    @if ($e->statut?->value === 'approuve' && $e->tournoi)
                        <a href="{{ route('tournois.licences', $e->tournoi) }}" wire:navigate class="ms-focus rounded-full px-4 py-2 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">Licences de mes joueurs</a>
                    @endif
                    @if ($p && $p->statut->value !== 'valide')
                        <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus rounded-full bg-ms-bleu px-4 py-2 text-sm font-semibold text-white hover:bg-ms-navy">
                            {{ $p->peutRecevoirJustificatif() ? 'Payer l’inscription' : 'Suivre le paiement' }}
                        </a>
                    @endif
                </article>
            @empty
                <p class="ms-carte mt-3 px-5 py-6 text-sm text-ms-gris">Vous n’avez pas encore inscrit d’équipe.</p>
            @endforelse

            @foreach ($ouverts as $t)
                <a href="{{ route('tournois.inscription', $t) }}" wire:navigate class="ms-focus mt-3 flex items-center justify-between gap-3 rounded-2xl bg-ms-jaune px-5 py-4 font-semibold text-ms-navy hover:brightness-95">
                    Inscrire une équipe au {{ $t->nom }}
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                </a>
            @endforeach
        </section>

        <section aria-labelledby="t-paiements">
            <h2 id="t-paiements" class="ms-titre text-2xl">Mes paiements</h2>
            @error('annulation')<p class="mt-2 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</p>@enderror
            @forelse ($paiements as $p)
                <div class="ms-carte mt-3 p-4" wire:key="p-{{ $p->id }}">
                    <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus flex items-center gap-4 rounded-lg">
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-semibold">{{ $p->libelle() }}</p>
                            <p class="text-sm text-ms-gris">{{ $p->reference }} · {{ $p->created_at->translatedFormat('j M Y') }}</p>
                        </div>
                        <div class="text-right">
                            <p class="font-bold tabular-nums">{{ $p->montantFormate() }}</p>
                            <p class="text-xs font-semibold {{ ['valide' => 'text-green-700', 'refuse' => 'text-orange-700', 'en_verification' => 'text-ms-bleu'][$p->statut->value] ?? 'text-ms-gris' }}">{{ $p->statut->label() }}</p>
                        </div>
                    </a>
                    @if ($p->peutEtreAnnuleParClient())
                        <div class="mt-3 flex flex-wrap items-start justify-end gap-2 border-t border-ms-ligne pt-3">
                            <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus inline-flex min-h-10 items-center rounded-full bg-ms-bleu px-4 text-sm font-semibold text-white hover:bg-ms-navy">Payer</a>
                            <x-ms.annuler-achat :paiement="$p" :action="'annuler(\''.$p->reference.'\')'" compact />
                        </div>
                    @endif
                </div>
            @empty
                <p class="ms-carte mt-3 px-5 py-6 text-sm text-ms-gris">Aucun paiement pour le moment.</p>
            @endforelse
        </section>
    </div>
</div>
