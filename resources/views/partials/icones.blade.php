{{-- Icône du site (réglable dans Administration > Paramètres), servie par l'application (/icones/…) et jamais par un
     fichier statique que l'hébergeur pourrait garder en ancienne version (icône Laravel). ?v= change à chaque nouvelle icône.
     Google n'accepte qu'une adresse explorable, carrée, multiple de 48 px : elle vient en premier. --}}
@once
<link rel="icon" href="{{ \App\Support\IconeSite::url('onglet-48.png') }}" type="image/png" sizes="48x48">
<link rel="icon" href="{{ \App\Support\IconeSite::url('application-192.png') }}" type="image/png" sizes="192x192">
<link rel="icon" href="{{ \App\Support\IconeSite::url('onglet.ico') }}" sizes="16x16 32x32 48x48">
<link rel="apple-touch-icon" href="{{ \App\Support\IconeSite::url('iphone-180.png') }}">
@endonce
