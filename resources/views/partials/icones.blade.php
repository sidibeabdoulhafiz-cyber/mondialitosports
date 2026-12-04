{{-- Icônes Mondialito, servies par l'application (/favicon.ico, /icones/…) et jamais par un fichier statique que
     l'hébergeur pourrait garder en ancienne version (icône Laravel).
     Google n'accepte qu'une adresse explorable (pas une image intégrée), carrée, multiple de 48 px : elle vient en premier. --}}
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/icones/application-192.png" type="image/png" sizes="192x192">
<link rel="icon" href="{{ \App\Http\Controllers\IconeController::ongletEnLigne() }}" type="image/png" sizes="32x32">
<link rel="apple-touch-icon" href="/icones/iphone-180.png">
