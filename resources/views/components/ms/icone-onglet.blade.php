{{-- Icône d'un onglet (site et espace tournoi) : même trait, même taille partout. --}}
@props(['nom', 'epais' => false])
@php
    $chemins = [
        'Accueil' => 'M3 11.5 12 4l9 7.5M5.5 9.5V20h5v-5h3v5h5V9.5',
        'Actualités' => 'M4 5h13v14H6a2 2 0 0 1-2-2V5Zm13 4h3v8a2 2 0 0 1-2 2M8 9h5M8 13h5',
        'Tournois' => 'M7 4h10v3a5 5 0 0 1-10 0V4Zm5 8v4m-4 4h8M7 6H4v1a3 3 0 0 0 3 3m10-4h3v1a3 3 0 0 1-3 3',
        'Statistiques' => 'M4 20V10m6 10V4m6 16v-7m4 7H2',
        'Matchs' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18Zm0 4.5 3.3 2.4-1.3 3.9h-4l-1.3-3.9L12 7.5Z',
        'Classements' => 'M3 20h18M5 20v-6h4v6m0 0V8h6v12m0 0v-9h4v9',
        'Phase finale' => 'M3 5h5v4H3zM3 15h5v4H3zM8 7h3v10H8m3-5h4m0-2h6v4h-6z',
        'Équipes' => 'M9 11a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Zm-6 9a6 6 0 0 1 12 0m1-16.5a3.5 3.5 0 0 1 0 7m5 9.5a6 6 0 0 0-4-5.6',
        'Comment se joue' => 'M4 5.5A1.5 1.5 0 0 1 5.5 4H11v16H5.5A1.5 1.5 0 0 1 4 18.5v-13ZM13 4h5.5A1.5 1.5 0 0 1 20 5.5v13a1.5 1.5 0 0 1-1.5 1.5H13V4Z',
        'Inscription' => 'M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm-7 9a7 7 0 0 1 11-5.7M19 14v6m-3-3h6',
        'Licences' => 'M4 5h16v14H4zM8 10h5m-5 4h8',
        'Palmarès' => 'M12 15a5 5 0 0 0 5-5V4H7v6a5 5 0 0 0 5 5Zm0 0v5m-4 0h8',
        'Historique' => 'M3 12a9 9 0 1 0 3-6.7L3 8m0-5v5h5m4-1v5l3 2',
        'Alertes' => 'M6 8a6 6 0 1 1 12 0c0 7 3 9 3 9H3s3-2 3-9m4.3 13a1.94 1.94 0 0 0 3.4 0',
        'À propos' => 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0-11v6m0-9h.01',
        'Contact' => 'M4 6h16v12H4zM4 7l8 6 8-6',
        'Compte' => 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8zM4 21a8 8 0 0 1 16 0',
        'Installer' => 'M12 3v12m-5-5 5 5 5-5M5 21h14',
    ];
@endphp
@if ($nom === 'Billetterie')
    <x-ms.icone-billet {{ $attributes }} />
@elseif ($nom === 'Votes')
    <x-ms.icone-vote {{ $attributes }} />
@else
    <svg {{ $attributes->merge(['class' => 'size-5']) }} viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="{{ $epais ? 2.4 : 1.9 }}" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $chemins[$nom] ?? $chemins['Accueil'] }}"/></svg>
@endif
