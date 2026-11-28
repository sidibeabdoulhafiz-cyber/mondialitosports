<header x-data="{ open: false, scrolled: false }" x-init="window.addEventListener('scroll', () => scrolled = window.scrollY > 20)" :class="scrolled ? 'shadow-md' : ''"
    class="sticky top-0 z-50 bg-blue-800  transition-shadow duration-300 border-b border-gray-100 ">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20">

            {{-- ── Logo ── --}}
            <a wire:navigate href="{{ route('accueil') }}" class="flex items-center gap-3 flex-shrink-0">
                <div class="w-9 h-9 rounded-full flex items-center justify-center flex-shrink-0"
                    style="background: var(--navy);">
                    <span class="font-display text-sm tracking-widest" style="color: var(--jaune);">MS</span>
                </div>
                <div class="hidden sm:block leading-none">
                    <p class="font-display text-xl tracking-wider text-gray-100">MONDIALITO</p>
                    <p class="text-[10px] font-medium tracking-[0.3em] uppercase text-gray-100">Sports</p>
                </div>
            </a>

            {{-- ── Navigation desktop : rubriques institutionnelles ── --}}
            <nav class="hidden md:flex items-center gap-1">
                <a wire:navigate href="{{ route('accueil') }}"
                    class="px-3 py-2 text-sm font-medium rounded-lg transition-colors
                          {{ request()->routeIs('accueil') ? 'text-gray-700 bg-yellow-300' : 'text-white hover:text-yellow-200' }}">
                    Accueil
                </a>
                <a wire:navigate href="{{ route('actualites') }}"
                    class="px-3 py-2 text-sm font-medium rounded-lg transition-colors
                          {{ request()->routeIs('actualites') || request()->routeIs('actualites.show') ? 'text-gray-700 bg-yellow-300' : 'text-white hover:text-yellow-200' }}">
                    Actualités
                </a>
                <a wire:navigate href="{{ route('apropos') }}"
                    class="px-3 py-2 text-sm font-medium rounded-lg transition-colors
                          {{ request()->routeIs('apropos') ? 'text-gray-700 bg-yellow-300' : 'text-white hover:text-yellow-200' }}">
                    À Propos
                </a>

                <a wire:navigate href="{{ route('contact') }}"
                    class="px-3 py-2 text-sm font-medium rounded-lg transition-colors
                          {{ request()->routeIs('contact') ? 'text-gray-700 bg-yellow-300' : 'text-white hover:text-yellow-200' }}">
                    Contact
                </a>
            </nav>

            {{-- seul pont vers le module applicatif ── --}}
            <div class="hidden md:block">
                
                <a wire:navigate href="{{ route('tournoi.accueil') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-bold
                          transition-all hover:scale-105 active:scale-95"
                    style="background: var(--jaune); color: var(--navy);">
                    {{-- Icône trophée --}}
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6" />
                        <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18" />
                        <path d="M4 22h16" />
                        <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22" />
                        <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22" />
                        <path d="M18 2H6v7a6 6 0 0 0 12 0V2z" />
                    </svg>
                    Tournoi Actif
                </a>
            </div>

            {{-- ── Burger mobile ── --}}
            <button @click="open = !open" class="md:hidden p-2 rounded-lg text-white hover:bg-gray-100 transition"
                aria-label="Ouvrir le menu">
                <svg x-show="!open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
                <svg x-show="open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2"
                    viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>

        </div>
    </div>

    {{-- ── Menu mobile ── --}}
    <div x-show="open" x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0"
        x-transition:leave-end="opacity-0 -translate-y-2"
        class="md:hidden border-t border-gray-100 bg-white px-4 pb-4 pt-2 space-y-1">

        <a wire:navigate href="{{ route('accueil') }}" @click="open = false"
            class="block px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs('accueil') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            Accueil
        </a>
        <a wire:navigate href="{{ route('actualites') }}" @click="open = false"
            class="block px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs('actualites') || request()->routeIs('actualites') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            Actualités
        </a>
        <a wire:navigate href="{{ route('apropos') }}" @click="open = false"
            class="block px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs('apropos') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            À Propos
        </a>
        <a wire:navigate href="{{ route('contact') }}" @click="open = false"
            class="block px-3 py-2.5 rounded-lg text-sm font-medium transition-colors
                  {{ request()->routeIs('contact') ? 'bg-blue-50 text-blue-700' : 'text-gray-700 hover:bg-gray-50' }}">
            À Propos
        </a>


        <div class="pt-2 border-t border-gray-100">
            {{-- {{ route('tournoi.accueil') }} --}}
            <a wire:navigate href="#" @click="open = false"
                class="flex items-center justify-center gap-2 w-full px-4 py-2.5 rounded-lg text-sm font-bold"
                style="background: var(--jaune); color: var(--navy);">
                Tournoi Actif
            </a>
        </div>
    </div>

</header>
