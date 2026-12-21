<div class="ms-page">
    <header class="relative isolate overflow-hidden bg-ms-navy text-white">
        @if ($offre->image)
            <img src="{{ asset('storage/'.$offre->image) }}" alt="" class="absolute inset-0 -z-10 size-full object-cover" fetchpriority="high" decoding="async">
            <div class="absolute inset-0 -z-10 bg-gradient-to-r from-ms-navy via-ms-navy/85 to-ms-navy/40" aria-hidden="true"></div>
        @endif
        <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6 sm:py-14">
            <x-ms.retour :secours="$offre->tournoi ? route('tournois.billets', $offre->tournoi) : route('billetterie')" theme="sombre" />
            <h1 class="ms-titre mt-4 text-4xl sm:text-5xl">{{ $offre->libelle }}</h1>
            <p class="mt-2 text-white/80">{{ $offre->tournoi?->nom }}</p>
            @if ($offre->fixture)
                <p class="mt-4 inline-flex flex-wrap items-center gap-x-3 gap-y-1 rounded-2xl bg-white/10 px-4 py-3 text-sm">
                    <strong>{{ $offre->fixture->equipeDomicile?->nom ?? 'À définir' }} – {{ $offre->fixture->equipeExterieur?->nom ?? 'À définir' }}</strong>
                    @if ($offre->fixture->date_planifie)<span>{{ $offre->fixture->date_planifie->translatedFormat('l j F, H\hi') }}</span>@endif
                </p>
            @endif
            <div class="mt-6">
                <x-partage :url="route('billetterie.offre', $offre)" :titre="$offre->libelle.' · '.($offre->tournoi?->nom ?? 'Mondialito Sports')" texte="Billets en vente" theme="sombre" libelle="Partager" />
            </div>
        </div>
    </header>

    <div class="mx-auto grid grid-cols-1 max-w-4xl gap-6 px-4 py-10 sm:px-6 md:grid-cols-[1fr_1.1fr]">
        <section class="space-y-4" aria-label="Informations">
            <div class="ms-carte p-5">
                <p class="text-sm text-ms-gris">Prix</p>
                <p class="ms-score text-3xl">{{ $offre->prixFormate() }}</p>
                @if ($offre->prix > 0)<p class="text-sm text-ms-gris">par billet</p>@endif
                <dl class="mt-4 space-y-2 border-t border-ms-ligne pt-4 text-sm">
                    @if ($restantes !== null)
                        <div class="flex justify-between gap-3"><dt class="text-ms-gris">Places restantes</dt><dd class="font-semibold">{{ $restantes }}</dd></div>
                    @endif
                    @if ($offre->vente_fin_at)
                        <div class="flex justify-between gap-3"><dt class="text-ms-gris">Fin de la vente</dt><dd class="font-semibold">{{ $offre->vente_fin_at->translatedFormat('j M Y, H\hi') }}</dd></div>
                    @endif
                    <div class="flex justify-between gap-3"><dt class="text-ms-gris">Par commande</dt><dd class="font-semibold">{{ $offre->max_par_commande }} billets maximum</dd></div>
                </dl>
            </div>
            @if ($offre->description)
                <p class="text-sm leading-relaxed text-ms-navy/80">{{ $offre->description }}</p>
            @endif
            <ol class="space-y-2 text-sm text-ms-gris">
                <li><strong class="text-ms-navy">Réservez</strong> : vos places sont bloquées 24 heures.</li>
                @if ($offre->prix > 0)
                    @if (\App\Services\SasPay::estConfigure())
                        <li><strong class="text-ms-navy">Payez en ligne</strong> : Wave, Orange Money, MTN MoMo, Moov Money ou carte bancaire, sur la page de paiement sécurisée.</li>
                    @else
                        <li><strong class="text-ms-navy">Payez avec Wave</strong> le montant exact, puis envoyez le reçu.</li>
                    @endif
                @endif
                <li><strong class="text-ms-navy">Recevez vos billets</strong> à QR code dans « Mon espace »{{ $offre->prix > 0 ? (\App\Services\SasPay::estConfigure() ? ', dès le paiement confirmé' : ', dès que le paiement est vérifié') : '' }}.</li>
                <li><strong class="text-ms-navy">Besoin d’autres places ?</strong> Vous pouvez passer une nouvelle commande à tout moment.</li>
            </ol>
        </section>

        <section class="ms-carte p-5 sm:p-6" aria-labelledby="t-achat">
            <h2 id="t-achat" class="text-xl font-bold">Réserver mes billets</h2>
            @if (! $enVente)
                <p class="mt-4 rounded-xl bg-ms-fond p-4 text-sm">{{ $restantes === 0 ? 'Complet : il ne reste plus de place.' : 'La vente de ces billets est terminée.' }}</p>
            @else
                <form wire:submit="commander" class="mt-4 space-y-4">
                    <div>
                        <span id="l-quantite" class="text-sm font-semibold">Nombre de billets</span>
                        <div class="mt-1 flex items-center gap-3" role="group" aria-labelledby="l-quantite">
                            <button type="button" wire:click="changerQuantite(-1)" class="ms-focus grid size-11 place-items-center rounded-full ring-1 ring-ms-ligne hover:bg-ms-fond" aria-label="Un billet de moins">−</button>
                            <output class="ms-score w-10 text-center text-2xl" aria-live="polite">{{ $quantite }}</output>
                            <button type="button" wire:click="changerQuantite(1)" class="ms-focus grid size-11 place-items-center rounded-full ring-1 ring-ms-ligne hover:bg-ms-fond" aria-label="Un billet de plus">+</button>
                        </div>
                        @error('quantite')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </div>
                    <fieldset class="space-y-3">
                        <legend class="text-sm font-semibold">{{ $quantite > 1 ? 'Nom de chaque personne' : 'Nom inscrit sur le billet' }}</legend>
                        @if ($quantite > 1)<p class="text-xs text-ms-gris">Chaque personne reçoit son propre billet avec son QR code.</p>@endif
                        @foreach ($titulaires as $i => $nom)
                            <label class="block" wire:key="titulaire-{{ $i }}">
                                @if ($quantite > 1)<span class="text-xs font-semibold text-ms-gris">Billet {{ $i + 1 }}</span>@endif
                                <input type="text" wire:model="titulaires.{{ $i }}" @if ($i === 0) autocomplete="name" @else autocomplete="off" @endif
                                    class="ms-focus mt-1 block w-full rounded-xl border border-ms-ligne bg-white px-4 py-3 text-base" placeholder="Prénom et nom">
                                @error('titulaires.'.$i)<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                            </label>
                        @endforeach
                    </fieldset>
                    <div class="flex items-baseline justify-between border-t border-ms-ligne pt-4">
                        <span class="text-sm text-ms-gris">Total</span>
                        <span class="ms-score text-2xl">{{ $offre->prix === 0 ? 'Gratuit' : number_format($offre->prix * $quantite, 0, ',', ' ').' F CFA' }}</span>
                    </div>
                    <button type="submit" class="ms-focus w-full rounded-full bg-ms-bleu px-6 py-3.5 font-bold text-white hover:bg-ms-navy disabled:opacity-60" wire:loading.attr="disabled">
                        @auth {{ $offre->prix === 0 ? 'Obtenir mes billets' : 'Réserver et payer' }} @else Se connecter pour réserver @endauth
                    </button>
                    @guest<p class="text-center text-xs text-ms-gris">Vos billets et les noms saisis seront gardés pendant la connexion.</p>@endguest
                </form>
            @endif
        </section>
    </div>
</div>
