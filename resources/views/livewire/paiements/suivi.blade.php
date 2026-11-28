@php
    $p = $paiement;
    $s = $p->statut->value;
    $etapes = [['Paiement Wave', in_array($s, ['en_verification', 'valide'])], ['Justificatif envoyé', in_array($s, ['en_verification', 'valide'])], ['Validé par Mondialito', $s === 'valide']];
@endphp
<div class="ms-page min-h-[70vh] py-8 sm:py-12" @if ($s === 'en_verification') wire:poll.30s.visible @endif>
    <div class="mx-auto max-w-xl px-4">
        <p class="text-sm text-ms-gris">Paiement {{ $p->reference }}</p>
        <h1 class="ms-titre mt-1 text-3xl">{{ $p->payable?->libellePaiement() }}</h1>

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
                <p class="mt-1 text-sm">Merci ! Votre paiement a été vérifié le {{ $p->verifie_at?->translatedFormat('j F à H:i') }}.</p>
            </div>
            @if ($p->payable instanceof \App\Models\CommandeBillet)
                <a href="{{ route('compte') }}#t-billets" wire:navigate class="ms-focus mt-4 flex w-full justify-center rounded-full bg-ms-bleu px-6 py-3.5 font-bold text-white hover:bg-ms-navy">Voir mes billets</a>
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
        @else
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
            <form wire:submit="envoyer" class="ms-carte mt-4 space-y-4 p-5" aria-labelledby="etape-justif">
                <h2 id="etape-justif" class="text-lg font-bold">2. Envoyez le justificatif</h2>
                <p class="text-sm text-ms-gris">Après le paiement, Wave affiche un reçu. Recopiez ses informations et ajoutez une capture d’écran.</p>
                <label class="block">
                    <span class="text-sm font-semibold">Numéro de transaction</span>
                    <input type="text" wire:model="transaction_id" autocomplete="off" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3 uppercase" placeholder="Ex. : T_ABC123XYZ">
                    @error('transaction_id')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="block">
                        <span class="text-sm font-semibold">Montant inscrit sur le reçu (F CFA)</span>
                        <input type="number" wire:model="montant_declare" inputmode="numeric" min="1" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3" placeholder="{{ $p->montant_attendu }}">
                        @error('montant_declare')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                    <label class="block">
                        <span class="text-sm font-semibold">Numéro Wave utilisé</span>
                        <input type="tel" wire:model="telephone" inputmode="tel" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3" placeholder="07 00 00 00 00">
                        @error('telephone')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                    </label>
                </div>
                <label class="block">
                    <span class="text-sm font-semibold">Capture du reçu</span>
                    <input type="file" wire:model="capture" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.bmp" class="mt-1 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-ms-ciel file:px-4 file:py-2 file:font-semibold file:text-ms-navy">
                    <p class="mt-1 text-xs text-ms-gris">JPG, PNG, WebP, GIF, AVIF ou BMP, 3 Mo au plus.</p>
                    <span wire:loading wire:target="capture" class="mt-1 block text-sm text-ms-gris">Chargement de l’image…</span>
                    @error('capture')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
                <button type="submit" class="ms-focus w-full rounded-full bg-ms-navy px-6 py-3.5 font-bold text-white hover:bg-ms-bleu disabled:opacity-60" wire:loading.attr="disabled" wire:target="envoyer, capture">
                    Envoyer le justificatif
                </button>
                <p class="text-center text-xs text-ms-gris">La capture n’est visible que par l’administration de Mondialito Sports.</p>
            </form>
        @endif
    </div>
</div>
