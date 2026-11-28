<!DOCTYPE html>
<html lang="fr">

<head>
    @include('partials.head')
    <style>
        /* Couleur d'action de l'administration : le bleu Mondialito */
        :root { --color-accent: #0C00FF; --color-accent-content: #0C00FF; --color-accent-foreground: #ffffff; }
        .dark { --color-accent: #8C86FF; --color-accent-content: #A9A5FF; --color-accent-foreground: #000A67; }
    </style>
</head>

<body class="min-h-screen bg-[#F6F7FB] dark:bg-zinc-900">
    @php
        $estAdmin = auth()->user()?->estAdmin();
        $enAttente = $estAdmin ? \App\Models\Equipe::where('statut', 'en_attente')->count() : 0;
        $aVerifier = $estAdmin ? \App\Models\Paiement::where('statut', 'en_verification')->count() : 0;
        $aSaisir = $estAdmin ? \App\Models\Fixture::whereIn('statut', ['planifie', 'encours'])->where('date_planifie', '<', now()->subHours(2))->count() : 0;
    @endphp

    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950">

        <flux:sidebar.header class="pb-2">
            <a href="{{ route('dashboard') }}" wire:navigate class="flex items-center gap-3 rounded-lg">
                <span class="grid size-10 place-items-center rounded-xl bg-[#000A67]">
                    <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-6 w-auto">
                </span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-zinc-900 dark:text-white">Mondialito Sports</span>
                    <span class="block text-xs text-zinc-500">Administration</span>
                </span>
            </a>
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            @if ($estAdmin)
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                    Tableau de bord
                </flux:sidebar.item>

                <flux:sidebar.group heading="Compétition" class="mt-4">
                    <flux:sidebar.item icon="trophy" :href="route('admin.tournois.index')" :current="request()->routeIs('admin.tournois.*')" wire:navigate>Tournois</flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('admin.matchs.index')" :current="request()->routeIs('admin.matchs.*', 'admin.match.*')" wire:navigate
                        :badge="$aSaisir ?: null" badge:color="amber">Matchs et résultats</flux:sidebar.item>
                    <flux:sidebar.item icon="user-group" :href="route('admin.equipe.index')" :current="request()->routeIs('admin.equipe.*')" wire:navigate
                        :badge="$enAttente ?: null" badge:color="blue">Équipes</flux:sidebar.item>
                    <flux:sidebar.item icon="user" :href="route('admin.joueurs.index')" :current="request()->routeIs('admin.joueurs.*', 'admin.joueur.*')" wire:navigate>Joueurs</flux:sidebar.item>
                    <flux:sidebar.item icon="squares-2x2" :href="route('admin.poule.index')" :current="request()->routeIs('admin.poule.*')" wire:navigate>Poules</flux:sidebar.item>
                    <flux:sidebar.item icon="list-bullet" :href="route('admin.classements.index')" :current="request()->routeIs('admin.classements.*')" wire:navigate>Classements</flux:sidebar.item>
                    <flux:sidebar.item icon="arrows-pointing-in" :href="route('admin.phases.index')" :current="request()->routeIs('admin.phases.*', 'admin.croisements.*')" wire:navigate>Phases finales</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group heading="Ventes et licences" class="mt-4">
                    <flux:sidebar.item icon="banknotes" :href="route('admin.paiements')" :current="request()->routeIs('admin.paiements*')" wire:navigate
                        :badge="$aVerifier ?: null" badge:color="blue">Paiements</flux:sidebar.item>
                    <flux:sidebar.item icon="ticket" :href="route('admin.billetterie')" :current="request()->routeIs('admin.billetterie')" wire:navigate>Billetterie</flux:sidebar.item>
                    <flux:sidebar.item icon="hand-raised" :href="route('admin.votes')" :current="request()->routeIs('admin.votes')" wire:navigate>Votes</flux:sidebar.item>
                    <flux:sidebar.item icon="identification" :href="route('admin.licences')" :current="request()->routeIs('admin.licences')" wire:navigate>Licences</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group heading="Site public" class="mt-4">
                    <flux:sidebar.item icon="newspaper" :href="route('admin.actualites.index')" :current="request()->routeIs('admin.actualites.*')" wire:navigate>Actualités</flux:sidebar.item>
                    <flux:sidebar.item icon="megaphone" :href="route('admin.annonces')" :current="request()->routeIs('admin.annonces')" wire:navigate>Annonces</flux:sidebar.item>
                    <flux:sidebar.item icon="photo" :href="route('admin.carousel')" :current="request()->routeIs('admin.carousel')" wire:navigate>Carrousel d’accueil</flux:sidebar.item>
                </flux:sidebar.group>
            @endif
        </flux:sidebar.nav>

        <flux:spacer />

        {{-- ── LIENS BAS ─────────────────────────────────────────── --}}
        <flux:sidebar.nav>
            <flux:sidebar.item icon="arrow-top-right-on-square" href="{{ route('accueil') }}" target="_blank">
                Voir le site public
            </flux:sidebar.item>
        </flux:sidebar.nav>

        {{-- ── USER MENU ────────────────────────────────────────── --}}
        <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />

    </flux:sidebar>

    {{-- ── MOBILE HEADER ────────────────────────────────────────── --}}
    <flux:header class="lg:hidden">
        <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
        <div class="flex items-center gap-2">
            <span class="grid size-8 place-items-center rounded-lg bg-[#000A67]"><img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-5 w-auto"></span>
            <span class="font-bold text-sm text-zinc-900 dark:text-white">Mondialito</span>
        </div>
        <flux:spacer />

        <flux:dropdown position="top" align="end">
            <flux:profile :initials="auth()->user()->initials()" icon-trailing="chevron-down" />
            <flux:menu>
                <flux:menu.radio.group>
                    <div class="p-0 text-sm font-normal">
                        <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                            <flux:avatar :name="auth()->user()->name" :initials="auth()->user()->initials()" />
                            <div class="grid flex-1 text-start text-sm leading-tight">
                                <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                            </div>
                        </div>
                    </div>
                </flux:menu.radio.group>
                <flux:menu.separator />
                <flux:menu.radio.group>
                    <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                        Paramètres
                    </flux:menu.item>
                </flux:menu.radio.group>
                <flux:menu.separator />
                <form method="POST" action="{{ route('logout') }}" class="w-full">
                    @csrf
                    <flux:menu.item as="button" type="submit" icon="arrow-right-start-on-rectangle"
                        class="w-full cursor-pointer">
                        Se déconnecter
                    </flux:menu.item>
                </form>
            </flux:menu>
        </flux:dropdown>
    </flux:header>

    {{ $slot }}

    @persist('toast')
        <flux:toast.group>
            <flux:toast />
        </flux:toast.group>
    @endpersist

    @fluxScripts
</body>

</html>
