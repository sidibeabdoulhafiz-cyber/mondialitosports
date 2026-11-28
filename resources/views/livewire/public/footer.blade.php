<footer style="background: var(--navy); color: #e2e8f0;">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">

        {{-- Grille principale --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 mb-12">

            {{-- Colonne Marque --}}
            <div class="lg:col-span-1">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center flex-shrink-0"
                        style="background: var(--jaune);">
                        <span class="font-display text-sm tracking-widest" style="color: var(--navy);">MS</span>
                    </div>
                    <div>
                        <p class="font-display text-xl leading-none tracking-wider text-white">MONDIALITO</p>
                        <p class="text-[10px] font-medium tracking-[0.3em] uppercase" style="color: var(--jaune);">
                            Sports</p>
                    </div>
                </div>
                <p class="text-sm leading-relaxed text-slate-300 max-w-xs">
                    Mondialito Sports est une organisation sportive dédiée à la promotion
                    du sport en général et à la valorisation des jeunes talents.
                    Compétitions, passion et excellence au service du sport.
                </p>

                {{-- Réseaux sociaux --}}
                <div class="flex gap-3 mt-5">
                    @foreach ([['icon' => 'M22 12c0-5.52-4.48-10-10-10S2 6.48 2 12c0 4.84 3.44 8.87 8 9.8V15H8v-3h2V9.5C10 7.57 11.57 6 13.5 6H16v3h-2c-.55 0-1 .45-1 1v2h3v3h-3v6.95c5.05-.5 9-4.76 9-9.95z', 'label' => 'Facebook'], ['icon' => 'M7.75 2h8.5A5.75 5.75 0 0 1 22 7.75v8.5A5.75 5.75 0 0 1 16.25 22h-8.5A5.75 5.75 0 0 1 2 16.25v-8.5A5.75 5.75 0 0 1 7.75 2zm0 1.5A4.25 4.25 0 0 0 3.5 7.75v8.5A4.25 4.25 0 0 0 7.75 20.5h8.5A4.25 4.25 0 0 0 20.5 16.25v-8.5A4.25 4.25 0 0 0 16.25 3.5h-8.5zM12 7a5 5 0 1 1 0 10A5 5 0 0 1 12 7zm0 1.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7zm5.25-2.25a1 1 0 1 1 0 2 1 1 0 0 1 0-2z', 'label' => 'Instagram'], ['icon' => 'M19.59 6.69a4.83 4.83 0 0 1-3.77-4.25V2h-3.45v13.67a2.89 2.89 0 0 1-2.88 2.5 2.89 2.89 0 0 1-2.89-2.89 2.89 2.89 0 0 1 2.89-2.89c.28 0 .54.04.79.1V9.01a6.33 6.33 0 0 0-.79-.05 6.34 6.34 0 0 0-6.34 6.34 6.34 6.34 0 0 0 6.34 6.34 6.34 6.34 0 0 0 6.33-6.34V8.75a8.16 8.16 0 0 0 4.77 1.52V6.82a4.85 4.85 0 0 1-1-.13z', 'label' => 'TikTok']] as $social)
                        <a href="#" aria-label="{{ $social['label'] }}"
                            class="w-8 h-8 rounded-full flex items-center justify-center transition-all hover:scale-110"
                            style="background: rgba(255,255,255,0.08); border: 1px solid rgba(255,255,255,0.15);">
                            <svg class="w-4 h-4 text-slate-300" fill="currentColor" viewBox="0 0 24 24">
                                <path d="{{ $social['icon'] }}" />
                            </svg>
                        </a>
                    @endforeach
                </div>
            </div>

            {{-- Tournois --}}
            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] uppercase mb-4" style="color: var(--jaune);">Tournois
                </h3>
                <ul class="space-y-2.5">
                    @foreach (['Mondialito', 'KO Mondialito', 'Veteran League'] as $t)
                        <li>
                            {{-- {{ route('tournoi.accueil') }} --}}
                            <a wire:navigate href=""
                                class="text-sm text-slate-300 hover:text-white transition-colors">
                                {{ $t }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Navigation --}}
            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] uppercase mb-4" style="color: var(--jaune);">
                    Navigation</h3>
                <ul class="space-y-2.5">
                    @foreach ([['Accueil', 'accueil'], ['Actualités', 'actualites'], ['À Propos', 'a-propos']] as [$label, $route])
                        <li>
                            {{-- {{ route($route) }} --}}
                            <a wire:navigate href=""
                                class="text-sm text-slate-300 hover:text-white transition-colors">
                                {{ $label }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Contact --}}
            <div>
                <h3 class="text-xs font-semibold tracking-[0.2em] uppercase mb-4" style="color: var(--jaune);">Contact
                </h3>
                <ul class="space-y-3">
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor"
                            stroke-width="2" viewBox="0 0 24 24">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z" />
                            <circle cx="12" cy="10" r="3" />
                        </svg>
                        <span class="text-sm text-slate-300">Toumodi, Côte d'Ivoire</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-slate-400" fill="none" stroke="currentColor"
                            stroke-width="2" viewBox="0 0 24 24">
                            <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z" />
                            <polyline points="22,6 12,13 2,6" />
                        </svg>
                        <span class="text-sm text-slate-300">mondialitosports@gmail.com</span>
                    </li>
                    <li class="mt-4">
                        {{-- {{ route('tournoi.inscription') }} --}}
                        <a wire:navigate href=""
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-semibold transition-all hover:scale-105"
                            style="background: var(--jaune); color: var(--navy);">
                            S'inscrire au tournoi
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        {{-- Barre basse --}}
        <div class="border-t pt-6 flex flex-col sm:flex-row items-center justify-between gap-3"
            style="border-color: rgba(255, 255, 255, 0.421);">
            <p class="text-xs text-slate-500">
                &copy; {{ date('Y') }} Mondialito Sports. Tous droits réservés.
            </p>
            <div class="flex gap-4">
                <a href="#" class="text-xs text-slate-500 hover:text-white transition-colors">Politique de
                    confidentialité</a>
                <a href="#" class="text-xs text-slate-500 hover:text-white transition-colors">Mentions légales</a>
            </div>
        </div>
    </div>
</footer>
