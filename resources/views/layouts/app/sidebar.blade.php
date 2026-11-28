<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">

<head>
    @include('partials.head')
</head>

<body class="min-h-screen bg-white dark:bg-zinc-800">

    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">

        {{-- ── LOGO ─────────────────────────────────────────────── --}}
        <flux:sidebar.header class="border-b border-zinc-200 dark:border-zinc-700 pb-4">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 bg-blue-500 rounded-lg flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="white" stroke-width="2" fill="none" />
                        <circle cx="12" cy="12" r="3" fill="white" />
                    </svg>
                </div>
                <div>
                    <p class="font-bold text-sm text-zinc-900 dark:text-white leading-none">
                        Mondialito
                    </p>
                    <p class="text-xs text-blue-500">Sports</p>
                </div>
            </div>
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        {{-- ── NAVIGATION ───────────────────────────────────────── --}}
        <flux:sidebar.nav>

            {{-- Principal --}}
            @if (auth()->user()?->estAdmin())
            <flux:sidebar.group heading="Principal">
                <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')"
                    wire:navigate>
                    Dashboard
                </flux:sidebar.item>
            </flux:sidebar.group>

            {{-- Tournois --}}
            <flux:sidebar.group heading="Tournois">
                <flux:sidebar.item icon="trophy" :href="route('admin.tournois.index')"
                    :current="request()->routeIs('admin.tournois.index')" wire:navigate>
                    Tournois
                </flux:sidebar.item>

                <flux:sidebar.item icon="user-group" :href="route('admin.equipe.index')"
                    :current="request()->routeIs('admin.equipe.index')" wire:navigate>
                    Équipes
                    @php $enAttente = \App\Models\Equipe::where('statut','en_attente')->count() @endphp
                    @if ($enAttente > 0)
                        <flux:badge color="red" size="sm">{{ $enAttente }}</flux:badge>
                    @endif
                </flux:sidebar.item>

                <flux:sidebar.item icon="user" :href="route('admin.joueurs.index')"
                    :current="request()->routeIs('admin.joueurs.index')" wire:navigate>
                    Joueurs
                </flux:sidebar.item>

                <flux:sidebar.item icon="calendar" :href="route('admin.matchs.index')"
                    :current="request()->routeIs('admin.matchs.index')" wire:navigate>
                    Matchs
                </flux:sidebar.item>

                <flux:sidebar.item icon="table-cells" :href="route('admin.poule.index')"
                    :current="request()->routeIs('admin.poule.index')" wire:navigate>
                    Phase de Groupes
                </flux:sidebar.item>

                <flux:sidebar.item icon="chart-bar" :href="route('admin.classements.index')"
                    :current="request()->routeIs('admin.classements.index')" wire:navigate>
                    Classements
                </flux:sidebar.item>

                <flux:sidebar.item icon="chart-bar" :href="route('admin.phases.index')"
                    :current="request()->routeIs('admin.phases.index')" wire:navigate>
                    Phase Finale
                </flux:sidebar.item>
            </flux:sidebar.group>

            {{-- Site Vitrine --}}
            <flux:sidebar.group heading="Site Vitrine">
                <flux:sidebar.item icon="newspaper" :href="route('admin.actualites.index')"
                    :current="request()->routeIs('admin.actualites.index')" wire:navigate>
                    Actualités
                </flux:sidebar.item>

                <flux:sidebar.item icon="photo" :href="route('dashboard')"
                    :current="request()->routeIs('admin.galeries*')" wire:navigate>
                    Galeries
                </flux:sidebar.item>

                <flux:sidebar.item icon="play" :href="route('admin.carousel')"
                    :current="request()->routeIs('admin.carousel')" wire:navigate>
                    Carrousels
                </flux:sidebar.item>
            </flux:sidebar.group>

            {{-- Système --}}
            <flux:sidebar.group heading="Système">
                <flux:sidebar.item icon="credit-card" :href="route('dashboard')"
                    :current="request()->routeIs('admin.paiements*')" wire:navigate>
                    Paiements
                </flux:sidebar.item>

                <flux:sidebar.item icon="ticket" :href="route('dashboard')"
                    :current="request()->routeIs('admin.tickets*')" wire:navigate>
                    Tickets
                </flux:sidebar.item>

                <flux:sidebar.item icon="user-circle" :href="route('dashboard')"
                    :current="request()->routeIs('admin.utilisateurs*')" wire:navigate>
                    Utilisateurs
                </flux:sidebar.item>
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
            <div class="w-7 h-7 bg-orange-500 rounded-md flex items-center justify-center">
                <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="10" stroke="white" stroke-width="2" fill="none" />
                    <circle cx="12" cy="12" r="3" fill="white" />
                </svg>
            </div>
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
