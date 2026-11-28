<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    @include('partials.head-site')
</head>
<body class="ms-page bg-white antialiased">
    <livewire:public.navbar />

    <main id="contenu">
        {{ $slot }}
    </main>

    <livewire:public.footer />

    @livewireScripts
</body>
</html>
