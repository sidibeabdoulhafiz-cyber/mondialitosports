@php $ouvert = \App\Models\Tournoi::where('statut', 'ouvert')->latest('date_debut')->first(); $lienInscription = $ouvert ? route('tournois.inscription', $ouvert) : route('contact'); @endphp
@php
    $c = config('mondialito');
    $reseaux = collect($c['reseaux'] ?? [])->filter();
@endphp
<footer class="bg-ms-navy text-white/80">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.3fr_1fr_1fr]">
        <div>
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="150" height="68" class="h-14 w-auto" loading="lazy">
            <p class="mt-4 max-w-sm text-sm leading-relaxed">
                Association de promotion du sport basée à Toumodi : organisation de tournois, accompagnement de projets sportifs et mise en valeur des jeunes talents.
            </p>
            @if ($reseaux->isNotEmpty())
                <ul class="mt-5 flex gap-2" aria-label="Nos réseaux sociaux">
                    @foreach ($reseaux as $nom => $url)
                        <li><a href="{{ $url }}" target="_blank" rel="noopener me" title="{{ $nom }}" aria-label="Mondialito Sports sur {{ $nom }}"
                            class="ms-focus grid size-10 place-items-center rounded-full ring-1 ring-white/25 transition hover:bg-ms-jaune hover:text-ms-navy hover:ring-ms-jaune">
                            <x-ms.icone-reseau :nom="$nom" class="size-5" />
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </div>

        <nav aria-label="Plan du site">
            <h2 class="text-sm font-semibold text-ms-jaune">Le site</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li><a href="{{ route('tournoi.actif') }}" class="hover:text-white">Le tournoi actif</a></li>
                <li><a href="{{ route('tournois') }}" wire:navigate class="hover:text-white">Tous les tournois</a></li>
                <li><a href="{{ route('actualites') }}" wire:navigate class="hover:text-white">Actualités</a></li>
                <li><a href="{{ route('billetterie') }}" wire:navigate class="hover:text-white">Billetterie</a></li>
                <li><a href="{{ route('votes') }}" wire:navigate class="hover:text-white">Votes et distinctions</a></li>
                <li><a href="{{ route('apropos') }}" wire:navigate class="hover:text-white">À propos</a></li>
            </ul>
        </nav>

        <div>
            <h2 class="text-sm font-semibold text-ms-jaune">Nous joindre</h2>
            <ul class="mt-3 space-y-2 text-sm">
                <li>{{ $c['ville'] }}</li>
                @if ($c['telephone'])<li><a href="tel:{{ preg_replace('/\s+/', '', $c['telephone']) }}" class="hover:text-white">{{ $c['telephone'] }}</a></li>@endif
                @if ($c['whatsapp'])<li><a href="https://wa.me/{{ $c['whatsapp'] }}" target="_blank" rel="noopener" class="hover:text-white">WhatsApp</a></li>@endif
                @if ($c['email'])<li><a href="mailto:{{ $c['email'] }}" class="break-all hover:text-white">{{ $c['email'] }}</a></li>@endif
            </ul>
            <a href="{{ $lienInscription }}" wire:navigate class="ms-focus mt-5 inline-flex rounded-full bg-ms-jaune px-4 py-2 text-sm font-bold text-ms-navy hover:brightness-95">Inscrire une équipe</a>
        </div>
    </div>
    <p class="border-t border-white/10 px-4 py-4 text-center text-xs text-white/50">© {{ date('Y') }} Mondialito Sports — Toumodi, Côte d’Ivoire</p>
</footer>
