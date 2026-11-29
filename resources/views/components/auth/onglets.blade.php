@props(['actif' => 'login'])
{{-- Bascule Connexion / Inscription : on passe de l'une à l'autre sans chercher le lien en bas de page. --}}
<nav class="grid grid-cols-2 gap-1 rounded-full bg-ms-fond p-1 ring-1 ring-ms-ligne" aria-label="Connexion ou inscription">
    @foreach (['login' => 'Se connecter', 'register' => 'Créer un compte'] as $route => $libelle)
        <a href="{{ route($route) }}" @if ($actif === $route) aria-current="page" @endif
            class="ms-focus rounded-full px-3 py-2.5 text-center text-sm font-bold transition {{ $actif === $route ? 'bg-white text-ms-navy shadow-sm ring-1 ring-ms-ligne' : 'text-ms-gris hover:text-ms-navy' }}">{{ $libelle }}</a>
    @endforeach
</nav>
