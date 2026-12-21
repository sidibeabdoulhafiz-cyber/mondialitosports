<!DOCTYPE html>
<html lang="fr" class="scroll-smooth">
<head>
    @include('partials.head-site')
</head>
<body class="ms-page bg-white pb-[calc(4rem+env(safe-area-inset-bottom))] antialiased lg:pb-0">
    <livewire:public.navbar />
    @php($fete = request()->routeIs('accueil') ? \App\Support\Fetes::enCours() : null)
    @if ($fete)
        @include('partials.fetes.haut', ['fete' => $fete])
    @endif

    <main id="contenu">
        <div class="px-4 sm:px-6"><x-ms.bienvenue /></div>
        {{ $slot }}
    </main>

    @if ($fete === 'noel')
        @include('partials.fetes.scene')
    @endif
    <livewire:public.footer />

    @include('partials.nouvelles-alertes')
    @livewireScripts
</body>
</html>
