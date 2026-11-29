@php $lienInscription = ! \App\Support\Acces::voitInscription() ? null : ($tournoi?->statut?->value === 'ouvert' ? route('tournois.inscription', $tournoi) : route('contact')); @endphp
<footer class="mt-16 bg-ms-navy text-white/80">
    <div class="mx-auto flex max-w-6xl flex-col gap-6 px-4 py-10 sm:flex-row sm:items-center sm:justify-between sm:px-6">
        <div class="space-y-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo-blanc.png') }}" alt="Mondialito Sports" width="110" height="50" class="h-11 w-auto" loading="lazy">
                <p class="max-w-xs text-sm">
                    Tournoi géré par Mondialito Sports, appartient à {{ $tournoi && ! $tournoi->est_mondialito ? $tournoi->organise_par : 'Mondialito Sports' }}.
                </p>
            </div>
            <x-ms.reseaux />
            <div class="mt-6">
                <p class="mb-2 text-sm font-semibold text-ms-jaune">Alertes</p>
                <x-ms.alertes ton="sombre" />
            </div>
        </div>
        <nav class="flex flex-wrap gap-x-5 gap-y-2 text-sm" aria-label="Liens du site">
            <a href="{{ route('accueil') }}" wire:navigate class="hover:text-white">Retour au site</a>
            <a href="{{ route('tournois') }}" wire:navigate class="hover:text-white">Tous les tournois</a>
            <a href="{{ route('actualites') }}" wire:navigate class="hover:text-white">Actualités</a>
            @if ($lienInscription)<a href="{{ $lienInscription }}" wire:navigate class="hover:text-white">Inscrire une équipe</a>@endif
            <a href="{{ route('contact') }}" wire:navigate class="hover:text-white">Contact</a>
        </nav>
    </div>
    <p class="border-t border-white/10 py-4 text-center text-xs text-white/60">© {{ date('Y') }} Mondialito Sports · Le média qui fait vivre le sport</p>
</footer>
