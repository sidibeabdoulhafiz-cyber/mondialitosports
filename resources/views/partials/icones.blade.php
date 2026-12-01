{{-- Icônes Mondialito : celle de l'onglet est intégrée à la page, les autres sont servies par l'application
     (/icones/…), jamais par un fichier statique que l'hébergeur pourrait garder en ancienne version. --}}
<link rel="icon" href="{{ \App\Http\Controllers\IconeController::ongletEnLigne() }}" type="image/png" sizes="32x32">
<link rel="icon" href="/icones/application-192.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/icones/iphone-180.png">
