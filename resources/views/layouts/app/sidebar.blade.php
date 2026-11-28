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
    @php $estAdmin = auth()->user()?->estAdmin(); @endphp

    <flux:sidebar sticky collapsible="mobile"
        class="border-e border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-950">

        <flux:sidebar.header class="pb-2">
            <a href="{{ route('accueil') }}" class="flex items-center gap-3 rounded-lg">
                <span class="grid size-10 place-items-center rounded-xl bg-[#000A67]">
                    <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="h-6 w-auto">
                </span>
                <span class="leading-tight">
                    <span class="block text-sm font-bold text-zinc-900 dark:text-white">Mondialito Sports</span>
                    <span class="block text-xs text-zinc-500">Mon compte</span>
                </span>
            </a>
            <flux:sidebar.collapse class="lg:hidden" />
        </flux:sidebar.header>

        <flux:sidebar.nav>
            @if ($estAdmin)
                <flux:sidebar.item icon="squares-2x2" href="/admin">Administration</flux:sidebar.item>
            @endif
            <flux:sidebar.item icon="user-circle" :href="route('compte')" :current="request()->routeIs('compte')" wire:navigate>Mon espace</flux:sidebar.item>
            <flux:sidebar.item icon="cog-6-tooth" :href="route('profile.edit')" :current="request()->routeIs('profile.*', 'user-password.*', 'appearance.*', 'two-factor.*', 'security.*')" wire:navigate>Mon compte</flux:sidebar.item>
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
