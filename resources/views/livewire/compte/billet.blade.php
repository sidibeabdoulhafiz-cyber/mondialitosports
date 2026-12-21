@php $o = $ticket->offre; $f = $o?->fixture; @endphp
<div>
    <div class="mx-auto max-w-sm px-0">
        <x-ms.retour :secours="route('compte.billets')" libelle="Mon espace" />
        @if ($total > 1)
            <nav class="mt-4 flex items-center justify-between gap-2 rounded-full bg-white p-1 ring-1 ring-ms-ligne print:hidden" aria-label="Billets de la commande">
                @if ($precedent)<a href="{{ route('billets.show', $precedent) }}" wire:navigate class="ms-focus grid size-10 place-items-center rounded-full hover:bg-ms-fond" aria-label="Billet précédent">‹</a>@else<span class="size-10"></span>@endif
                <span class="text-sm font-semibold">Billet {{ $position }} sur {{ $total }}</span>
                @if ($suivant)<a href="{{ route('billets.show', $suivant) }}" wire:navigate class="ms-focus grid size-10 place-items-center rounded-full hover:bg-ms-fond" aria-label="Billet suivant">›</a>@else<span class="size-10"></span>@endif
            </nav>
        @endif

        <article class="mt-4 overflow-hidden rounded-[1.75rem] bg-white shadow-sm ring-1 ring-ms-ligne">
            @if ($o?->image)
                <img src="{{ asset('storage/'.$o->image) }}" alt="" class="aspect-[16/9] w-full object-cover">
            @endif
            <header class="bg-ms-navy px-6 pb-6 pt-5 text-white">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" class="h-7 w-auto">
                <h1 class="ms-titre mt-4 text-3xl leading-none">{{ $o?->libelle }}</h1>
                <p class="mt-1 text-sm text-white/75">{{ $o?->tournoi?->nom }}</p>
                @if ($f)
                    <p class="mt-3 text-sm font-semibold">{{ $f->equipeDomicile?->nom ?? 'À définir' }} – {{ $f->equipeExterieur?->nom ?? 'À définir' }}</p>
                    @if ($f->date_planifie)<p class="text-sm text-white/75">{{ $f->date_planifie->translatedFormat('l j F, H\hi') }}</p>@endif
                @endif
            </header>

            <div class="relative border-t-2 border-dashed border-ms-ligne">
                <span class="absolute -left-3 -top-3 size-6 rounded-full bg-ms-fond" aria-hidden="true"></span>
                <span class="absolute -right-3 -top-3 size-6 rounded-full bg-ms-fond" aria-hidden="true"></span>
            </div>

            <div class="px-6 py-6 text-center">
                @if ($ticket->statut === 'valide')
                    <div wire:ignore data-qr="{{ $ticket->lienControle() }}" data-qr-libelle="QR code du billet {{ $ticket->numero }}" class="mx-auto aspect-square w-full max-w-[260px] [&_svg]:size-full"></div>
                    <p class="mt-3 text-sm text-ms-gris">Présentez ce QR code à l’entrée. Il ne peut servir qu’une fois.</p>
                @else
                    <p class="rounded-2xl bg-ms-fond px-4 py-10 font-semibold {{ $ticket->statut === 'annule' ? 'text-ms-direct' : '' }}">
                        {{ $ticket->statut === 'utilise' ? 'Billet utilisé le '.$ticket->utilise_at?->translatedFormat('j M à H\hi') : 'Billet annulé' }}
                    </p>
                @endif
                <dl class="mt-5 grid grid-cols-2 gap-3 text-left text-sm">
                    <div><dt class="text-ms-gris">Titulaire</dt><dd class="font-bold">{{ $ticket->titulaire }}</dd></div>
                    <div><dt class="text-ms-gris">N° du billet</dt><dd class="font-mono font-bold">{{ $ticket->numero }}</dd></div>
                </dl>
            </div>
        </article>

        @if ($total > 1 && $valides > 0)
            <a href="{{ route('billets.imprimer', $ticket) }}" target="_blank" rel="noopener" class="ms-focus mt-5 block w-full rounded-full bg-ms-navy px-6 py-3 text-center text-sm font-semibold text-white hover:bg-ms-bleu print:hidden">{{ $valides > 1 ? 'Imprimer les '.$valides.' billets, un par page' : 'Imprimer le billet encore valide' }}</a>
        @endif
        <button type="button" onclick="window.print()" class="ms-focus mt-3 w-full rounded-full px-6 py-3 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-white print:hidden">{{ $total > 1 ? 'Imprimer seulement ce billet' : 'Imprimer ou enregistrer en PDF' }}</button>
        <p class="mt-3 text-center text-xs text-ms-gris print:hidden">Astuce : faites une capture d’écran du billet pour l’avoir même sans connexion.</p>
    </div>
</div>
