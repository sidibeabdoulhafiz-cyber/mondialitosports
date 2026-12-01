{{-- En-tête commun au site vitrine et à l'espace tournoi : identique sur les deux pour que la navigation
     (wire:navigate) passe de l'un à l'autre sans recharger la feuille de style ni les polices. --}}
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}">
{{-- Application installable (écran d'accueil) : indispensable pour les alertes sur iPhone --}}
<link rel="manifest" href="/manifest.webmanifest">
{{-- Icône de l'onglet : la silhouette Mondialito (?v= : oblige les navigateurs à oublier l'ancienne) --}}
<link rel="icon" href="/favicon.ico?v=3" sizes="48x48">
<link rel="icon" href="/favicon.svg?v=3" type="image/svg+xml">
<link rel="icon" href="/favicon-32.png?v=3" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/apple-touch-icon.png?v=3">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="Mondialito">
<meta name="format-detection" content="telephone=no">
@if (config('mondialito.push.cle_publique'))<meta name="ms-push-cle" content="{{ config('mondialito.push.cle_publique') }}">@endif
<title>{{ $title ?? 'Mondialito Sports, le média qui fait vivre le sport' }}</title>
@include('partials.seo')
{{-- Polices préchargées : le texte s'affiche tout de suite dans la bonne police --}}
@foreach (\App\Support\Polices::aPrecharger() as $police)
    <link rel="preload" href="{{ $police }}" as="font" type="font/woff2" crossorigin>
@endforeach
@vite(['resources/css/app.css', 'resources/js/app.js'])
@livewireStyles
