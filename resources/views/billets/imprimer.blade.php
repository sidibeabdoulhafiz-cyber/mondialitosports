{{-- Billets d'une commande, un par page A4. QR codes dessinés par le serveur : la page s'imprime sans attendre de script. --}}
@php($qrs = $billets->mapWithKeys(fn ($b) => [$b->id => \App\Support\QrPng::donnees($b->lienControle())]))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Imprimer mes billets | Mondialito Sports</title>
    @if ($qrs->contains(null)) @vite('resources/js/app.js') @endif
    <style>
        @page { size: A4 portrait; margin: 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #F3F5FC; color: #000A67; font: 16px/1.45 Barlow, Arial, sans-serif; }
        .barre { position: sticky; top: 0; display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: 12px 20px; padding: 14px 16px; background: #fff; border-bottom: 1px solid #dfe3f2; }
        .barre p { margin: 0; }
        .barre a { color: inherit; }
        .barre button { min-height: 44px; padding: 0 24px; border: 0; border-radius: 99px; background: #000A67; color: #fff; font: inherit; font-weight: 700; cursor: pointer; }
        .billet { width: 100%; max-width: 480px; margin: 24px auto; background: #fff; border: 1px solid #c9cfe6; border-radius: 20px; overflow: hidden; }
        .haut { padding: 24px 28px; background: #000A67; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .haut img { display: block; height: 40px; width: auto; }
        h1 { margin: 18px 0 4px; font-size: 28px; line-height: 1.1; }
        .haut p { margin: 4px 0 0; }
        .bas { padding: 24px 28px; text-align: center; }
        .qr { display: block; width: 260px; max-width: 100%; aspect-ratio: 1; margin: 0 auto; image-rendering: pixelated; }
        .qr svg { width: 100%; height: 100%; }
        dl { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin: 20px 0 0; text-align: left; }
        dt { color: #5b6285; font-size: 14px; } dd { margin: 0; font-weight: 700; overflow-wrap: anywhere; }
        .vide { padding: 60px 20px; text-align: center; }
        @media print {
            body { background: #fff; }
            .barre { display: none; }
            .billet { margin: 0 auto; break-inside: avoid; break-after: page; }
            .billet:last-child { break-after: auto; }
        }
    </style>
</head>
<body>
    <div class="barre">
        <a href="{{ route('billets.show', $ticket) }}">Retour au billet</a>
        @if ($billets->isNotEmpty())
            <p>{{ $billets->count() }} billet{{ $billets->count() > 1 ? 's' : '' }}, un par page</p>
            <button type="button" onclick="window.print()">Imprimer ou enregistrer en PDF</button>
        @endif
    </div>
    @forelse ($billets as $b)
        @php($f = $b->offre?->fixture)
        <article class="billet">
            <div class="haut">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports">
                <h1>{{ $b->offre?->libelle }}</h1>
                <p>{{ $b->offre?->tournoi?->nom }}</p>
                @if ($f)
                    <p><strong>{{ $f->equipeDomicile?->nom ?? 'À définir' }} contre {{ $f->equipeExterieur?->nom ?? 'À définir' }}</strong></p>
                    @if ($f->date_planifie)<p>{{ $f->date_planifie->translatedFormat('l j F, H\hi') }}</p>@endif
                @endif
            </div>
            <div class="bas">
                @if ($qrs[$b->id])
                    <img class="qr" src="data:image/png;base64,{{ base64_encode($qrs[$b->id]) }}" alt="QR code du billet {{ $b->numero }}">
                @else
                    <div class="qr" data-qr="{{ $b->lienControle() }}" data-qr-libelle="QR code du billet {{ $b->numero }}"></div>
                @endif
                <p>Présentez ce QR code à l’entrée. Il ne peut servir qu’une fois.</p>
                <dl>
                    <div><dt>Titulaire</dt><dd>{{ $b->titulaire }}</dd></div>
                    <div><dt>N° du billet</dt><dd>{{ $b->numero }}</dd></div>
                </dl>
            </div>
        </article>
    @empty
        <p class="vide">Aucun billet valide à imprimer dans cette commande.</p>
    @endforelse
</body>
</html>
