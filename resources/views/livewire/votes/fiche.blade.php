<div class="ms-page">
    <header class="relative isolate overflow-hidden bg-ms-navy text-white">
        @if ($vote->image)
            <img src="{{ asset('storage/'.$vote->image) }}" alt="" class="absolute inset-0 -z-10 size-full object-cover" fetchpriority="high" decoding="async">
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ms-navy via-ms-navy/85 to-ms-navy/40" aria-hidden="true"></div>
        @endif
        <div class="mx-auto max-w-5xl px-4 py-10 sm:px-6 sm:py-14">
            <a href="{{ route('votes') }}" wire:navigate class="text-sm text-white/70 hover:text-white">Votes et distinctions</a>
            <h1 class="ms-titre mt-2 text-4xl sm:text-5xl">{{ $vote->titre }}</h1>
            @if ($vote->tournoi)<p class="mt-1 text-white/80">{{ $vote->tournoi->nom }}</p>@endif
            <p class="mt-4 text-sm text-white/80">
                @if ($etat === 'a_venir')
                    Le vote ouvre le {{ $vote->debut_at->translatedFormat('l j F à H\hi') }}.
                @elseif ($etat === 'clos')
                    Vote terminé{{ $vote->fin_at ? ' le '.$vote->fin_at->translatedFormat('j F Y') : '' }}.
                @else
                    <span class="font-semibold text-ms-jaune">Vote ouvert</span>{{ $vote->fin_at ? ' jusqu’au '.$vote->fin_at->translatedFormat('l j F à H\hi') : '' }}.
                    {{ $vote->estGratuit() ? 'Gratuit : une voix par compte.' : $vote->prixFormate().' la voix, payable avec Wave.' }}
                @endif
            </p>
            <div class="mt-6">
                <x-partage :url="route('votes.show', $vote)" :titre="$vote->titre" texte="Votez vous aussi" theme="sombre" libelle="Partager le vote" />
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-5xl space-y-6 px-4 py-10 sm:px-6">
        @if ($vote->description)
            <p class="max-w-3xl leading-relaxed text-ms-navy/85">{{ $vote->description }}</p>
        @endif

        @if (session('succes'))
            <p role="status" class="rounded-2xl bg-green-50 px-5 py-4 text-sm font-semibold text-green-900 ring-1 ring-green-200">{{ session('succes') }}</p>
        @endif
        @if ($dejaVote)
            <p class="rounded-2xl bg-ms-ciel px-5 py-4 text-sm">Vous avez voté pour <strong>{{ $dejaVote->candidat?->nom }}</strong>. Merci !</p>
        @endif
        @error('vote')<p class="rounded-2xl bg-red-50 px-5 py-4 text-sm font-semibold text-red-800 ring-1 ring-red-200">{{ $message }}</p>@enderror

        @if ($voirResultats && $somme > 0)
            <p class="text-sm text-ms-gris">{{ number_format($somme, 0, ',', ' ') }} voix comptées{{ $vote->estGratuit() ? '' : ' (les voix payées sont comptées après vérification du paiement)' }}.</p>
        @endif

        <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            @forelse ($candidats as $c)
                @php
                    $total = $totaux[$c->id] ?? 0;
                    $pct = $somme > 0 ? round($total * 100 / $somme) : 0;
                    $choisi = $choix === $c->id;
                @endphp
                <li wire:key="c-{{ $c->id }}" class="ms-carte overflow-hidden {{ $choisi ? 'ring-2 ring-ms-bleu' : '' }}">
                    <div class="flex items-center gap-4 p-4">
                        @if ($c->photo)
                            <img src="{{ asset('storage/'.$c->photo) }}" alt="" class="size-16 shrink-0 rounded-2xl object-cover" loading="lazy">
                        @else
                            <span class="ms-titre grid size-16 shrink-0 place-items-center rounded-2xl bg-ms-ciel text-xl text-ms-bleu" aria-hidden="true">{{ $c->initiales() }}</span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="font-bold">{{ $c->nom }}</p>
                            @if ($c->precision)<p class="truncate text-sm text-ms-gris">{{ $c->precision }}</p>@endif
                            @if ($voirResultats && $somme > 0)
                                <div class="mt-2 flex items-center gap-2">
                                    <div class="h-2 flex-1 overflow-hidden rounded-full bg-ms-fond"><div class="h-full rounded-full bg-ms-bleu" style="width: {{ $pct }}%"></div></div>
                                    <span class="w-20 text-right text-xs font-semibold tabular-nums">{{ $total }} · {{ $pct }} %</span>
                                </div>
                            @endif
                        </div>
                        @if ($etat === 'ouvert' && ! $dejaVote && ! $choisi)
                            <button type="button" wire:click="choisir({{ $c->id }})" class="ms-focus shrink-0 rounded-full bg-ms-jaune px-4 py-2 text-sm font-bold text-ms-navy hover:brightness-95">Voter</button>
                        @endif
                    </div>

                    @if ($choisi)
                        <form wire:submit="voter" class="space-y-3 border-t border-ms-ligne bg-ms-fond/60 p-4">
                            @if ($vote->estGratuit())
                                <p class="text-sm">Confirmez votre voix pour <strong>{{ $c->nom }}</strong>. Vous ne pourrez voter qu’une fois.</p>
                            @else
                                <label class="flex items-center justify-between gap-3 text-sm">
                                    <span class="font-semibold">Nombre de voix</span>
                                    <input type="number" wire:model.live.debounce.300ms="voix" min="1" max="{{ $vote->max_voix_par_achat }}" inputmode="numeric" class="ms-focus w-24 rounded-xl border border-ms-ligne bg-white px-3 py-2 text-right">
                                </label>
                                <p class="text-right text-sm">Total : <strong>{{ number_format(max(1, (int) $voix) * $vote->prix_voix, 0, ',', ' ') }} F CFA</strong></p>
                                @error('voix')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                            @endif
                            <div class="flex gap-2">
                                <button type="button" wire:click="$set('choix', null)" class="ms-focus rounded-full px-4 py-2.5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-white">Annuler</button>
                                <button type="submit" wire:loading.attr="disabled" class="ms-focus flex-1 rounded-full bg-ms-bleu px-4 py-2.5 text-sm font-bold text-white hover:bg-ms-navy">
                                    @auth {{ $vote->estGratuit() ? 'Confirmer mon vote' : 'Payer avec Wave' }} @else Se connecter pour voter @endauth
                                </button>
                            </div>
                        </form>
                    @endif
                </li>
            @empty
                <li class="ms-carte px-6 py-10 text-center text-ms-gris sm:col-span-2">Les candidats seront bientôt annoncés.</li>
            @endforelse
        </ul>
    </div>
</div>
