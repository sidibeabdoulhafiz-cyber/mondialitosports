{{-- Bascule Profil / Sécurité, en haut des deux pages. --}}
<nav class="mb-6 grid grid-cols-2 gap-1 rounded-full bg-white p-1 ring-1 ring-ms-ligne sm:inline-grid sm:w-80" aria-label="Paramètres du compte">
    @foreach (['profile.edit' => 'Profil', 'security.edit' => 'Sécurité'] as $route => $libelle)
        <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif
            class="ms-focus rounded-full px-3 py-2.5 text-center text-sm font-bold transition {{ request()->routeIs($route) ? 'bg-ms-navy text-white' : 'text-ms-gris hover:text-ms-navy' }}">{{ $libelle }}</a>
    @endforeach
</nav>
