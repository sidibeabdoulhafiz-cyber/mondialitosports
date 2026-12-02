<!DOCTYPE html>
{{-- Aperçu intégré au back-office (iframe) : la page publique, sans menu ni pied de page. Hauteur envoyée au parent. --}}
<html lang="fr">
<head>
    @include('partials.head-site')
    <meta name="robots" content="noindex">
</head>
<body class="ms-page antialiased">
    <main class="p-3 sm:p-5">{{ $slot }}</main>
    @livewireScripts
    <script>
        (() => {
            const envoyer = () => parent.postMessage({ msApercu: true, hauteur: document.documentElement.scrollHeight }, location.origin);
            new ResizeObserver(envoyer).observe(document.body);
            addEventListener('load', envoyer);
        })();
    </script>
</body>
</html>
