@php
    $p = $paiement;
    $s = $p->statut->value;
    $etapes = $enLigne
        ? [['Choix du moyen', true], ['Paiement', $s === 'valide'], ['Confirmé', $s === 'valide']]
        : [['Paiement Wave', in_array($s, ['en_verification', 'valide'])], ['Justificatif envoyé', in_array($s, ['en_verification', 'valide'])], ['Validé par Mondialito', $s === 'valide']];
@endphp
<div @if ($s === 'en_verification') wire:poll.30s.visible @elseif ($enLigne && $p->saspay_session_id && $s === 'en_attente') wire:poll.10s.visible="verifierEnLigne" @endif>
    <div class="mx-auto max-w-xl">
        <x-ms.retour :secours="$p->pagePrecedente()" fermer class="mb-5" />
        <p class="text-sm text-ms-gris">Paiement {{ $p->reference }}</p>
        <h1 class="ms-titre mt-1 text-3xl">{{ $p->libelle() }}</h1>

        {{-- Étapes --}}
        <ol class="mt-5 grid grid-cols-3 gap-2 text-center text-xs font-semibold">
            @foreach ($etapes as $i => [$libelle, $fait])
                <li class="rounded-xl px-2 py-2.5 {{ $fait ? 'bg-ms-navy text-white' : 'bg-white text-ms-gris ring-1 ring-ms-ligne' }}">
                    <span class="block text-base">{{ $fait ? '✓' : $i + 1 }}</span>{{ $libelle }}
                </li>
            @endforeach
        </ol>

        <div class="ms-carte mt-5 flex items-center justify-between gap-4 p-5">
            <span class="text-sm text-ms-gris">Montant à payer</span>
            <span class="ms-score text-3xl">{{ $p->montantFormate() }}</span>
        </div>

        @if ($s === 'valide')
            <div class="mt-5 rounded-2xl bg-green-50 p-5 text-green-900 ring-1 ring-green-200">
                <p class="font-bold">Paiement validé</p>
                <p class="mt-1 text-sm">Merci ! Votre paiement a été {{ $p->fournisseur === 'saspay' ? 'confirmé' : 'vérifié' }} le {{ $p->verifie_at?->translatedFormat('j F à H:i') }}.</p>
            </div>
            @if ($p->payable instanceof \App\Models\CommandeBillet)
                <a href="{{ route('compte.billets') }}" wire:navigate class="ms-focus mt-4 flex w-full justify-center rounded-full bg-ms-bleu px-6 py-3.5 font-bold text-white hover:bg-ms-navy">Voir mes billets</a>
            @elseif ($p->payable instanceof \App\Models\VoteParticipation && $p->payable->vote)
                <a href="{{ route('votes.show', $p->payable->vote) }}" wire:navigate class="ms-focus mt-4 flex w-full justify-center rounded-full bg-ms-bleu px-6 py-3.5 font-bold text-white hover:bg-ms-navy">Voir le vote</a>
            @else
                <a href="{{ route('compte') }}" wire:navigate class="ms-lien mt-4 inline-block">Retour à mon espace</a>
            @endif
        @elseif ($s === 'en_verification')
            <div class="mt-5 rounded-2xl bg-ms-ciel p-5 ring-1 ring-ms-bleu/20">
                <p class="font-bold">Justificatif reçu, vérification en cours</p>
                <p class="mt-1 text-sm text-ms-gris">Nous comparons votre reçu avec notre compte Wave. Vous recevrez un e-mail dès que c’est validé (en général dans la journée).</p>
                <p class="mt-3 text-sm">Transaction : <span class="font-semibold">{{ $p->transaction_id }}</span></p>
            </div>
        @elseif ($s !== 'annule' && $enLigne)
            {{-- Paiement en ligne : Wave, Orange Money, MTN, Moov ou carte, confirmé automatiquement --}}
            <section class="ms-carte mt-5 p-5" aria-labelledby="etape-enligne">
                <h2 id="etape-enligne" class="text-lg font-bold">Payez en ligne</h2>
                <p class="mt-1 text-sm text-ms-gris">Choisissez Wave, Orange Money, MTN MoMo, Moov Money ou une carte bancaire sur la page de paiement sécurisée. Votre achat est confirmé automatiquement, sans reçu à envoyer.</p>
                <div class="mt-3 flex flex-wrap gap-1.5" aria-hidden="true">
                    @foreach (['Wave' => 'bg-[#1DC8FF] text-[#002B5C]', 'Orange Money' => 'bg-[#FF7900] text-white', 'MTN MoMo' => 'bg-[#FFCC00] text-black', 'Moov Money' => 'bg-[#0066B3] text-white', 'Carte' => 'bg-ms-navy text-white'] as $nom => $cls)
                        <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $cls }}">{{ $nom }}</span>
                    @endforeach
                </div>
                <button type="button" wire:click="payerEnLigne" wire:loading.attr="disabled"
                    class="ms-focus mt-4 flex w-full items-center justify-center gap-2 rounded-full bg-ms-jaune px-6 py-3.5 font-bold text-ms-navy hover:brightness-95 disabled:opacity-60">
                    <span wire:loading.remove wire:target="payerEnLigne">Payer {{ $p->montantFormate() }}</span>
                    <span wire:loading wire:target="payerEnLigne">Ouverture de la page de paiement…</span>
                </button>
                <p class="mt-2 text-center text-xs text-ms-gris">Prix tout compris : vous payez exactement {{ $p->montantFormate() }}, sans frais ajoutés.</p>
                @error('enligne')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                @if ($p->saspay_session_id)
                    <p class="mt-3 rounded-xl bg-ms-ciel p-3 text-sm">Vous avez déjà ouvert la page de paiement. Si vous avez payé, la confirmation arrive ici toute seule dans quelques instants.</p>
                @endif
                @if (\App\Services\SasPay::estTest())
                    <p class="mt-3 text-center text-xs font-semibold text-orange-700">Mode test : aucun argent réel n’est débité.</p>
                @endif
            </section>
            @php $motifAnnulation = $p->motifNonAnnulable(); @endphp
            @if ($motifAnnulation === null)
                <x-ms.annuler-achat :paiement="$p" class="mt-4" />
            @endif
        @elseif ($s !== 'annule')
            @if ($s === 'refuse')
                <div class="mt-5 rounded-2xl bg-orange-50 p-5 text-orange-900 ring-1 ring-orange-200">
                    <p class="font-bold">Justificatif refusé</p>
                    <p class="mt-1 text-sm">{{ $p->motif_refus }}</p>
                    <p class="mt-2 text-sm">Corrigez puis renvoyez votre justificatif ci-dessous.</p>
                </div>
            @endif

            {{-- Étape 1 : payer --}}
            <section class="ms-carte mt-5 p-5" aria-labelledby="etape-payer">
                <h2 id="etape-payer" class="text-lg font-bold">1. Payez avec Wave</h2>
                @if ($lienWave)
                    <p class="mt-1 text-sm text-ms-gris">Le montant exact est déjà rempli : il vous suffit de confirmer dans l’application Wave.</p>
                    <a href="{{ $lienWave }}" target="_blank" rel="noopener" class="ms-focus mt-4 flex items-center justify-center gap-2 rounded-full bg-[#1DC8FF] px-6 py-3.5 font-bold text-[#002B5C] hover:brightness-95">
                        Payer {{ $p->montantFormate() }} avec Wave
                    </a>
                    <div class="mt-3 flex flex-wrap justify-center gap-x-4 gap-y-1 text-sm">
                        <a href="https://wa.me/?text={{ rawurlencode('Paiement Mondialito '.$p->reference.' : '.$lienWave) }}" target="_blank" rel="noopener" class="ms-lien">M’envoyer le lien sur WhatsApp</a>
                        <button type="button" class="ms-lien" x-data="{ ok: false }" x-on:click="navigator.clipboard?.writeText(@js($lienWave)); ok = true; setTimeout(() => ok = false, 2000)">
                            <span x-text="ok ? 'Lien copié ✓' : 'Copier le lien'">Copier le lien</span>
                        </button>
                    </div>
                    <p class="mt-3 text-center text-xs text-ms-gris">Sur ordinateur : envoyez-vous le lien et ouvrez-le sur votre téléphone.</p>
                @else
                    <p class="mt-2 rounded-xl bg-ms-fond p-4 text-sm">
                        Le paiement Wave en ligne n’est pas encore activé. Contactez l’organisation au
                        <a href="https://wa.me/{{ config('mondialito.whatsapp') }}" class="ms-lien" target="_blank" rel="noopener">{{ config('mondialito.telephone') }}</a>
                        en précisant la référence <strong>{{ $p->reference }}</strong>.
                    </p>
                @endif
            </section>

            {{-- Étape 2 : justificatif --}}
            @php
                $champ = 'ms-focus mt-1 w-full rounded-xl border px-4 py-3 text-base';
                $libre = $champ.' border-ms-ligne bg-white';
                $grise = $champ.' cursor-not-allowed border-ms-ligne/60 bg-ms-fond text-ms-navy/70';
                $badge = '<span class="ms-lu ml-1 inline-flex items-center gap-1 rounded-full bg-ms-ciel px-2 py-0.5 text-[11px] font-semibold text-ms-navy"><svg class="size-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>Lu sur la capture</span>';
            @endphp
            <form wire:submit="envoyer" x-data="lectureRecu({{ (int) $p->montant_attendu }})" class="ms-carte mt-4 space-y-4 p-5" aria-labelledby="etape-justif">
                <h2 id="etape-justif" class="text-lg font-bold">2. Envoyez la capture du reçu</h2>
                <p class="text-sm text-ms-gris">Après le paiement, Wave affiche un reçu. Faites une capture d’écran et ajoutez-la ici : ses informations sont lues automatiquement.</p>

                <label class="block">
                    <span class="text-sm font-semibold">Capture du reçu Wave</span>
                    <input type="file" wire:model="capture" x-on:change="choisir($event)" accept="image/jpeg,image/png,image/webp,image/gif,image/avif,image/bmp,.jpg,.jpeg,.png,.webp,.gif,.avif,.bmp"
                        class="mt-1 block w-full text-base file:mr-3 file:min-h-11 file:rounded-full file:border-0 file:bg-ms-ciel file:px-4 file:py-2 file:font-semibold file:text-ms-navy">
                    <p class="mt-1 text-xs text-ms-gris">Capture d’écran entière, 3 Mo au plus.</p>
                    @error('capture')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>

                <div x-show="apercu" x-cloak class="flex items-start gap-4 rounded-2xl bg-ms-fond p-3">
                    <img :src="apercu" alt="Aperçu de la capture" class="h-28 w-auto shrink-0 rounded-lg object-contain ring-1 ring-ms-ligne">
                    <div class="min-w-0 text-sm" role="status" aria-live="polite">
                        <p x-show="etat === 'lecture'" class="font-semibold">Lecture du reçu… <span x-text="progres + ' %'"></span></p>
                        <p x-show="etat === 'lecture'" class="mt-1 text-xs text-ms-gris">Quelques secondes. La première fois, le lecteur se télécharge.</p>
                        <p x-show="etat === 'lu'" x-cloak class="font-semibold text-green-700">Reçu lu : vérifiez les informations ci-dessous.</p>
                        <p x-show="etat === 'partiel'" x-cloak class="font-semibold">Reçu lu en partie : complétez les champs restés blancs.</p>
                        <p x-show="etat === 'echec'" x-cloak class="font-semibold">Le reçu n’a pas pu être lu. Vérifiez que la capture est nette et complète, ou remplissez les champs vous-même.</p>
                    </div>
                </div>

                <fieldset class="space-y-4" x-bind:disabled="etat === 'lecture'">
                    <label class="block">
                        <span class="text-sm font-semibold">Numéro de transaction</span>@if ($this->estVerrouille('transaction_id')){!! $badge !!}@endif
                        <input type="text" wire:model="transaction_id" autocomplete="off" autocapitalize="characters" spellcheck="false" @readonly($this->estVerrouille('transaction_id'))
                            class="{{ $this->estVerrouille('transaction_id') ? $grise : $libre }} font-mono uppercase" placeholder="Ex. : T_ABC123XYZ">
                        @error('transaction_id')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold">Date et heure du paiement</span>@if ($this->estVerrouille('paye_at')){!! $badge !!}@endif
                        <input type="datetime-local" wire:model="paye_at" @readonly($this->estVerrouille('paye_at'))
                            class="{{ $this->estVerrouille('paye_at') ? $grise : $libre }} min-h-12 appearance-none">
                        @error('paye_at')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <label class="block">
                            <span class="text-sm font-semibold">Montant (F CFA)</span>@if ($this->estVerrouille('montant')){!! $badge !!}@endif
                            <input type="number" wire:model="montant_declare" inputmode="numeric" min="1" @readonly($this->estVerrouille('montant'))
                                class="{{ $this->estVerrouille('montant') ? $grise : $libre }}" placeholder="{{ $p->montant_attendu }}">
                            @error('montant_declare')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                        </label>
                        <label class="block">
                            <span class="text-sm font-semibold">Numéro sur le reçu</span>@if ($this->estVerrouille('telephone')){!! $badge !!}@endif
                            <input type="tel" wire:model="telephone" inputmode="tel" @readonly($this->estVerrouille('telephone'))
                                class="{{ $this->estVerrouille('telephone') ? $grise : $libre }}" placeholder="07 00 00 00 00">
                            @error('telephone')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                        </label>
                    </div>
                </fieldset>

                <button type="submit" class="ms-focus min-h-12 w-full rounded-full bg-ms-navy px-6 py-3.5 font-bold text-white hover:bg-ms-bleu disabled:opacity-60"
                    wire:loading.attr="disabled" wire:target="envoyer, capture" x-bind:disabled="etat === 'lecture'">
                    <span wire:loading.remove wire:target="envoyer">Envoyer le justificatif</span>
                    <span wire:loading wire:target="envoyer">Envoi…</span>
                </button>
                @error('annulation')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                <p class="text-center text-xs text-ms-gris">Les champs grisés viennent de votre capture et ne peuvent pas être modifiés. La capture n’est visible que par l’administration de Mondialito Sports, qui vérifie chaque paiement sur le compte Wave.</p>
            </form>

            {{-- Renoncer à l'achat (pas encore payé) --}}
            @php $motifAnnulation = $p->motifNonAnnulable(); @endphp
            @if ($motifAnnulation === null)
                <x-ms.annuler-achat :paiement="$p" class="mt-4" />
            @else
                <p class="mt-4 text-center text-xs text-ms-gris">Annulation impossible : {{ $motifAnnulation }}</p>
            @endif
        @endif
        @if ($s === 'annule')
            <div class="mt-5 rounded-2xl bg-ms-fond p-5 ring-1 ring-ms-ligne">
                <p class="font-bold">Achat annulé</p>
                <p class="mt-1 text-sm text-ms-gris">Ce paiement n’est plus attendu.</p>
            </div>
        @endif
    </div>
</div>
