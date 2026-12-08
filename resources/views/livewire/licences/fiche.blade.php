@php $j = $licence->joueur; @endphp
<div class="ms-page min-h-[70vh] py-8 sm:py-12">
    <div class="mx-auto max-w-md px-4">
        <article class="overflow-hidden rounded-[1.75rem] bg-white shadow-sm ring-1 ring-ms-ligne">
            <header class="relative bg-ms-navy px-6 py-5 text-white">
                <div class="absolute inset-y-0 right-6 w-3 -skew-x-12 bg-ms-jaune" aria-hidden="true"></div>
                <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" class="relative h-7 w-auto">
                <p class="relative mt-3 text-sm text-white/75">Licence joueur</p>
                <h1 class="ms-titre relative pr-10 text-3xl leading-none">{{ $licence->tournoi?->nom }}</h1>
            </header>

            <div class="flex items-center gap-4 px-6 pt-6">
                @if ($licence->photoAffichee())
                    <img src="{{ asset('storage/'.$licence->photoAffichee()) }}" alt="" class="size-24 shrink-0 rounded-2xl object-cover">
                @else
                    <span class="ms-titre grid size-24 shrink-0 place-items-center rounded-2xl bg-ms-ciel text-3xl text-ms-bleu" aria-hidden="true">{{ mb_substr($j?->prenom ?? '', 0, 1) }}{{ mb_substr($j?->nom ?? '', 0, 1) }}</span>
                @endif
                <div class="min-w-0">
                    <p class="text-2xl font-bold leading-tight">{{ $j?->prenom }} {{ $j?->nom }}</p>
                    <p class="text-ms-gris">{{ $licence->equipe?->nom }}</p>
                    @if ($j?->poste || $j?->dorsard !== null)<p class="text-sm text-ms-gris">{{ collect([$j->poste?->nom, $j->dorsard !== null ? 'n° '.$j->dorsard : null])->filter()->implode(' · ') }}</p>@endif
                </div>
            </div>

            <div class="mx-6 mt-5 flex items-center justify-between rounded-2xl px-4 py-3 {{ $valide ? 'bg-green-50 text-green-900' : 'bg-red-50 text-red-900' }}">
                <span class="font-bold">{{ $valide ? 'Licence valide' : ($licence->statut->value === 'suspendu' ? 'Licence suspendue' : 'Licence expirée') }}</span>
                @if ($licence->expire_at)<span class="text-sm">jusqu’au {{ $licence->expire_at->translatedFormat('j M Y') }}</span>@endif
            </div>

            <div class="flex items-end justify-between gap-4 px-6 py-6">
                <dl class="text-sm">
                    <dt class="text-ms-gris">N° de licence</dt>
                    <dd class="font-mono text-lg font-bold">{{ $licence->numero_licence }}</dd>
                </dl>
                <div wire:ignore data-qr="{{ route('licences.show', $licence->numero_licence) }}" data-qr-libelle="QR code de vérification de la licence" class="size-28 shrink-0 [&_svg]:size-full"></div>
            </div>
        </article>

        <div class="mt-5 flex flex-wrap justify-center gap-3 print:hidden">
            <x-partage :url="route('licences.show', $licence->numero_licence)" :titre="'Licence de '.trim(($j?->prenom ?? '').' '.($j?->nom ?? '')).' · '.($licence->tournoi?->nom ?? '')" texte="Ma licence Mondialito Sports" libelle="Partager la licence" />
            <button type="button" onclick="window.print()" class="ms-focus rounded-full px-5 py-2.5 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-white">Imprimer</button>
        </div>
        <p class="mt-4 text-center text-xs text-ms-gris">Scannez le QR code pour vérifier la licence en direct sur mondialitosports.com.</p>
    </div>
</div>
