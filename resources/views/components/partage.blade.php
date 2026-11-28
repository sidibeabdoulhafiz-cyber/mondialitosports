{{--
    Bouton « Partager » réutilisable (tournoi, match, actualité, vote, ticket, licence…).

    <x-partage :url="route('…')" titre="Mondialito 2026" texte="Suivez le tournoi en direct" />
    <x-partage … theme="sombre" />   (pour les pages à fond foncé)

    Sur téléphone : ouvre le menu de partage natif (WhatsApp, Facebook, Messenger, SMS…).
    Sinon : liens directs WhatsApp, Facebook, X, Telegram + « Copier le lien ».
    L'aperçu (image, titre, description) vient des balises Open Graph de la page partagée.
--}}
@props([
    'url' => null,
    'titre' => null,
    'texte' => null,
    'theme' => 'clair',
    'libelle' => 'Partager',
])

@php
    $lien = $url ?: url()->current();
    $titre = $titre ?: 'Mondialito Sports';
    $message = trim(($texte ? $texte.' · ' : '').$titre);
    $enc = fn ($v) => rawurlencode($v);

    $liens = [
        'WhatsApp' => ['https://wa.me/?text='.$enc($message.' '.$lien), '#25D366',
            'M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.33 4.95L2.05 22l5.25-1.38a9.9 9.9 0 0 0 4.74 1.21h.01c5.46 0 9.91-4.45 9.91-9.91C21.96 6.45 17.5 2 12.04 2Zm5.8 14.03c-.25.69-1.44 1.32-1.98 1.37-.5.05-.98.24-3.3-.69-2.8-1.1-4.58-3.97-4.72-4.15-.14-.18-1.12-1.49-1.12-2.85 0-1.35.71-2.02.96-2.3.25-.27.55-.34.73-.34h.53c.17 0 .4-.06.62.48.25.6.84 2.05.91 2.2.07.14.12.31.02.5-.09.18-.14.3-.27.46-.14.16-.29.36-.41.48-.14.14-.28.29-.12.56.16.27.71 1.17 1.52 1.89 1.05.93 1.93 1.22 2.2 1.36.27.14.43.11.59-.07.16-.18.68-.79.86-1.07.18-.27.36-.23.61-.14.25.09 1.58.75 1.85.88.27.14.45.2.52.31.07.12.07.66-.18 1.35Z'],
        'Facebook' => ['https://www.facebook.com/sharer/sharer.php?u='.$enc($lien), '#1877F2',
            'M13.5 21v-7.5h2.53l.38-2.94H13.5V8.69c0-.85.24-1.43 1.46-1.43h1.56V4.63a20.9 20.9 0 0 0-2.27-.12c-2.25 0-3.79 1.37-3.79 3.89v2.16H7.92v2.94h2.54V21h3.04Z'],
        'X' => ['https://twitter.com/intent/tweet?text='.$enc($message).'&url='.$enc($lien), '#000000',
            'M17.75 3h3.07l-6.7 7.66L22 21h-6.17l-4.83-6.32L5.47 21H2.4l7.17-8.2L2 3h6.33l4.37 5.78L17.75 3Zm-1.08 16.2h1.7L7.4 4.73H5.58L16.67 19.2Z'],
        'Telegram' => ['https://t.me/share/url?url='.$enc($lien).'&text='.$enc($message), '#229ED9',
            'M21.43 4.3 18.3 19.06c-.24 1.04-.85 1.3-1.72.81l-4.76-3.5-2.3 2.21c-.25.25-.47.47-.95.47l.34-4.83 8.79-7.94c.38-.34-.08-.53-.6-.19L6.24 13.1l-4.68-1.46c-1.02-.32-1.04-1.02.21-1.5L20.1 3.07c.85-.32 1.6.19 1.33 1.23Z'],
    ];
    $sombre = $theme === 'sombre';
@endphp

<div
    x-data="{
        ouvert: false,
        copie: false,
        async partager() {
            const donnees = { title: @js($titre), text: @js($message), url: @js($lien) };
            if (navigator.share) {
                try { await navigator.share(donnees); return; } catch (e) { if (e && e.name === 'AbortError') return; }
            }
            this.ouvert = ! this.ouvert;
        },
        async copier() {
            try { await navigator.clipboard.writeText(@js($lien)); }
            catch (e) { const t = document.createElement('textarea'); t.value = @js($lien); document.body.appendChild(t); t.select(); document.execCommand('copy'); t.remove(); }
            this.copie = true; setTimeout(() => this.copie = false, 2000);
        },
    }"
    x-on:keydown.escape.window="ouvert = false"
    x-on:click.outside="ouvert = false"
    {{ $attributes->merge(['class' => 'relative inline-block']) }}
>
    <button type="button" x-on:click="partager()"
        class="inline-flex items-center gap-2 rounded-full {{ $libelle === '' ? 'p-2.5' : 'px-4 py-2' }} text-sm font-semibold transition active:scale-95 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 {{ $sombre ? 'bg-white/10 text-white hover:bg-white/20 focus-visible:ring-white/60 focus-visible:ring-offset-transparent' : 'bg-[#000A67] text-white hover:bg-[#0C00FF] focus-visible:ring-[#0C00FF]' }}"
        x-bind:aria-expanded="ouvert" @if ($libelle === '') aria-label="Partager" title="Partager" @endif>
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
        {{ $libelle }}
    </button>

    {{-- Fond assombri (mobile uniquement) --}}
    <div x-cloak x-show="ouvert" x-transition.opacity x-on:click="ouvert = false"
        class="fixed inset-0 z-40 bg-black/40 sm:hidden"></div>

    <div x-cloak x-show="ouvert"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        class="fixed inset-x-3 bottom-3 z-50 rounded-2xl border border-black/5 bg-white p-2 pb-[max(0.5rem,env(safe-area-inset-bottom))] text-[#000A67] shadow-2xl sm:absolute sm:inset-x-auto sm:bottom-auto sm:left-0 sm:mt-2 sm:w-60 sm:pb-2"
        role="menu">
        <p class="px-3 pt-2 pb-1 text-xs font-semibold uppercase tracking-wider text-slate-400 sm:hidden">Partager</p>
        @foreach ($liens as $nom => [$href, $couleur, $icone])
            <a href="{{ $href }}" target="_blank" rel="noopener" role="menuitem" x-on:click="ouvert = false"
                class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-slate-100">
                <span class="flex size-8 items-center justify-center rounded-full text-white" style="background: {{ $couleur }}">
                    <svg class="size-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="{{ $icone }}"/></svg>
                </span>
                {{ $nom }}
            </a>
        @endforeach
        <button type="button" x-on:click="copier()" role="menuitem"
            class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-sm font-medium hover:bg-slate-100">
            <span class="flex size-8 items-center justify-center rounded-full bg-[#FEF503] text-[#000A67]">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M10 13a5 5 0 0 0 7.07 0l2.83-2.83a5 5 0 0 0-7.07-7.07L11.5 4.5"/><path d="M14 11a5 5 0 0 0-7.07 0L4.1 13.83a5 5 0 0 0 7.07 7.07l1.33-1.33"/></svg>
            </span>
            <span x-text="copie ? 'Lien copié ✓' : 'Copier le lien'">Copier le lien</span>
        </button>
    </div>
</div>
