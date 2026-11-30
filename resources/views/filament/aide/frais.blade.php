{{-- Aide au calcul des frais Mobile Money sous un champ de montant (administration). --}}
@php
    use App\Support\FraisMobileMoney as F;
    $f = fn (int $v) => number_format($v, 0, ',', ' ').' F';
    $d = F::detail($montant);
    $pourNet = F::prixPourNet($montant);
    $ronds = F::prixRonds($pourNet);
    $taux = config('mondialito.frais');
@endphp
@if (! $rempli)
    <span></span>
@elseif ($montant === 0)
    <div class="rounded-xl bg-gray-50 px-4 py-3 text-sm text-gray-600 ring-1 ring-gray-200 dark:bg-white/5 dark:text-gray-300 dark:ring-white/10">
        Gratuit : aucuns frais de paiement.
    </div>
@else
    <div class="block w-full"><div class="space-y-3 rounded-xl bg-gray-50 p-4 text-sm ring-1 ring-gray-200 dark:bg-white/5 dark:ring-white/10">
        <p class="flex flex-wrap items-center gap-2 font-semibold text-gray-950 dark:text-white">
            <span class="rounded-full bg-sky-100 px-2 py-0.5 text-xs font-bold text-sky-800 dark:bg-sky-500/15 dark:text-sky-300">Frais Mobile Money</span>
            Wave, Orange Money, MTN, Moov
        </p>

        <div class="grid gap-3">
            {{-- 1. Le client paie exactement ce montant --}}
            <div class="rounded-lg bg-white p-3 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-500">Si le client paie {{ $f($montant) }}</p>
                <dl class="mt-2 space-y-1 text-gray-700 dark:text-gray-300">
                    <div class="flex justify-between gap-3"><dt>Frais d’encaissement ({{ str_replace('.', ',', $taux['encaissement_taux']) }} %, min. {{ $taux['encaissement_min'] }} F)</dt><dd class="whitespace-nowrap tabular-nums">{{ $f($d['encaissement']) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt>Frais de retrait estimés ({{ str_replace('.', ',', $taux['retrait_taux']) }} %)</dt><dd class="whitespace-nowrap tabular-nums">{{ $f($d['retrait']) }}</dd></div>
                    <div class="flex justify-between gap-3 border-t border-gray-200 pt-1 font-semibold dark:border-white/10"><dt>Total des frais</dt><dd class="whitespace-nowrap tabular-nums">{{ $f($d['frais']) }}</dd></div>
                </dl>
                <p class="mt-2 flex items-center justify-between gap-3 rounded-lg bg-emerald-50 px-3 py-2 font-bold text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">
                    <span>Vous retirez net</span><span class="whitespace-nowrap tabular-nums">≈ {{ $f($d['net']) }}</span>
                </p>
                <p class="mt-1 text-xs text-gray-500">+ {{ $d['fixe'] }} F fixes, payés une seule fois à chaque retrait groupé vers votre compte.</p>
            </div>

            {{-- 2. L'organisation veut recevoir ce montant : prix conseillés --}}
            <div class="rounded-lg bg-white p-3 ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-white/10">
                <p class="text-xs font-bold uppercase tracking-wide text-gray-500">Pour recevoir {{ $f($montant) }} net</p>
                <p class="mt-2 text-gray-700 dark:text-gray-300">
                    Le client devrait payer <strong class="whitespace-nowrap tabular-nums text-gray-950 dark:text-white">{{ $f($pourNet) }}</strong>
                    <span class="text-xs text-gray-500">(+{{ F::pourcentage($montant, $pourNet) }})</span>.
                    Un prix rond inspire plus confiance :
                </p>
                <ul class="mt-2 space-y-1.5">
                    @foreach ($ronds as $i => $p)
                        <li class="flex items-center justify-between gap-3 rounded-lg px-3 py-1.5 {{ $i === 0 ? 'bg-sky-50 dark:bg-sky-500/10' : 'bg-gray-50 dark:bg-white/5' }}">
                            <span><strong class="tabular-nums text-gray-950 dark:text-white">{{ $f($p) }}</strong> <span class="text-xs text-gray-500">{{ $i === 0 ? 'prix arrondi' : 'palier rond' }}</span></span>
                            <span class="whitespace-nowrap text-xs font-semibold text-emerald-700 dark:text-emerald-300">net ≈ {{ $f(F::net($p)) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        @if (F::petitMontant($montant))
            <p class="rounded-lg bg-amber-50 px-3 py-2 text-amber-900 ring-1 ring-amber-200 dark:bg-amber-500/10 dark:text-amber-200 dark:ring-amber-500/20">
                <strong>Petit montant.</strong> Les {{ $d['fixe'] }} F fixes de retrait pèsent lourd sur un seul paiement : attendez d’avoir plusieurs paiements avant de retirer.
            </p>
        @endif
        <p class="text-xs text-gray-500"><strong>Conseil :</strong> intégrez le prix arrondi directement dans le prix du billet ou de l’inscription, plutôt que d’afficher une ligne « Frais de transaction » au paiement. Les clients paient plus volontiers un prix clair.</p>
    </div></div>
@endif
