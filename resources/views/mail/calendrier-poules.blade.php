<x-mail::message>
# Le calendrier des poules est prêt

Bonjour {{ $prenom }},

voici le calendrier des matchs de poules de **{{ $tournoi->nom }}**, en pièce jointe :

- en **PDF**, à imprimer ou à garder sur votre téléphone ;
- en **image**, à partager à vos joueurs et supporters sur WhatsApp ou Facebook.

Les horaires peuvent changer (météo, terrain…). Les changements s’affichent tout de suite sur le site, avec la mention « Reporté » ou « Avancé ».

<x-mail::button :url="$lien">
Voir les matchs en direct
</x-mail::button>

Bon tournoi à toute votre équipe !
</x-mail::message>
