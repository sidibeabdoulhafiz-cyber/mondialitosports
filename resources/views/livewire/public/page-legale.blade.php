{{-- Pages légales : textes modifiables dans l'administration (Pages légales). --}}
@php $liens = ['confidentialite' => 'Confidentialité', 'conditions' => 'Conditions d’utilisation', 'cookies' => 'Cookies']; @endphp
<div class="ms-page bg-white">
    <article class="mx-auto max-w-3xl px-5 py-12 sm:px-6 sm:py-16">
        <nav class="mb-8 flex flex-wrap gap-2" aria-label="Pages légales">
            @foreach ($liens as $cle => $libelle)
                <a href="{{ route('legal.'.$cle) }}" wire:navigate @if ($page === $cle) aria-current="page" @endif
                    class="ms-focus rounded-full px-4 py-2 text-sm font-semibold ring-1 {{ $page === $cle ? 'bg-ms-navy text-white ring-ms-navy' : 'text-ms-navy ring-ms-ligne hover:bg-ms-fond' }}">{{ $libelle }}</a>
            @endforeach
        </nav>

        <header>
            <h1 class="ms-titre text-4xl uppercase sm:text-6xl">{{ $titre }}</h1>
            <p class="mt-3 text-sm text-ms-gris">Dernière mise à jour : {{ $majLe }}</p>
        </header>

        <div class="ms-texte-legal mt-10 text-[17px] leading-relaxed text-ms-navy/85 [&_a]:ms-lien [&_a]:text-ms-bleu [&_a]:underline [&_h2]:ms-titre [&_h2]:mt-10 [&_h2]:text-2xl [&_h2]:text-ms-navy [&_h3]:mt-6 [&_h3]:font-bold [&_li]:ml-5 [&_li]:list-disc [&_ol>li]:list-decimal [&_p]:mt-3 [&_ul]:mt-3 [&_ul]:space-y-1.5">
            {!! $contenu !!}
        </div>

        <p class="mt-12 rounded-2xl bg-ms-fond px-5 py-4 text-sm text-ms-gris">Une question ? <a href="{{ route('contact') }}" wire:navigate class="ms-lien">Contactez Mondialito Sports</a>.</p>
    </article>
</div>
