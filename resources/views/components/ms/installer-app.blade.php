{{-- « Installer l'application » : seulement quand c'est possible (Android/ordinateur) ou utile (iPhone non installé). --}}
<div x-data="installerApp()" x-show="visible" x-cloak>
    <button type="button" x-on:click="installer()" role="menuitem"
        class="ms-focus flex min-h-12 w-full items-center gap-3 rounded-2xl px-3 text-left text-sm font-semibold hover:bg-ms-fond">
        <x-ms.icone-onglet nom="Installer" class="size-5 text-ms-bleu" />
        <span class="flex-1">Installer l’application</span>
    </button>
    <p x-show="aide" x-cloak class="mx-3 mb-2 rounded-2xl bg-ms-ciel p-3 text-xs text-ms-navy">
        Sur iPhone : touchez <strong>Partager</strong> puis <strong>Sur l’écran d’accueil</strong>. Mondialito s’ouvrira ensuite comme une application, et pourra vous envoyer des alertes.
    </p>
</div>
