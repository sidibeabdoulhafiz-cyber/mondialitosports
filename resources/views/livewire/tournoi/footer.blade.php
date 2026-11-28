@php $lienInscription = $tournoi?->statut?->value === 'ouvert' ? route('tournois.inscription', $tournoi) : route('contact'); @endphp
<footer class="mt-16 bg-ms-navy text-white/80">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="flex items-center gap-4">
            <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="110" height="50" class="h-11 w-auto" loading="lazy">
            <p class="max-w-xs text-sm">
                @if ($tournoi && ! $tournoi->est_mondialito)
                    Tournoi géré par Mondialito Sports — appartient à {{ $tournoi->organise_par }}.
                @else
                    Tournoi géré par Mondialito Sports — appartient à Mondialito Sports.
                @endif
            </p>
        </div>
        <nav class="flex flex-wrap gap-x-5 gap-y-2 text-sm" aria-label="Liens du site">
            <a href="{{ route('accueil') }}" wire:navigate class="hover:text-white">Mondialito Sports</a>
            <a href="{{ route('tournois') }}" wire:navigate class="hover:text-white">Tous les tournois</a>
            <a href="{{ route('actualites') }}" wire:navigate class="hover:text-white">Actualités</a>
            <a href="{{ route('billetterie') }}" wire:navigate class="hover:text-white">Billetterie</a>
            <a href="{{ route('votes') }}" wire:navigate class="hover:text-white">Votes</a>
            <a href="{{ $lienInscription }}" wire:navigate class="hover:text-white">Inscrire une équipe</a>
            <a href="{{ route('contact') }}" wire:navigate class="hover:text-white">Contact</a>
        </nav>
    </div>
    <p class="border-t border-white/10 py-4 text-center text-xs text-white/50">© {{ date('Y') }} Mondialito Sports — Toumodi, Côte d’Ivoire</p>
</footer>
