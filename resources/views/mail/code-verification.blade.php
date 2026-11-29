<x-mail::message>
# Bonjour {{ $prenom }},

Merci pour votre inscription sur Mondialito Sports. Voici votre code de confirmation :

<x-mail::panel>
<div style="font-size:34px;font-weight:800;letter-spacing:10px;text-align:center;color:#000A67;">{{ $code }}</div>
</x-mail::panel>

Saisissez-le sur la page d’inscription pour terminer. Il est valable {{ $minutes }} minutes.

<x-mail::button :url="$lien">Saisir mon code</x-mail::button>

Vous n’êtes pas à l’origine de cette inscription ? Ignorez simplement ce message.

À très vite au stade,<br>
Mondialito Sports
</x-mail::message>
