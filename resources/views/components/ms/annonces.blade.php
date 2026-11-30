{{--
    Encarts « Annonces » : autres tournois, événements sportifs, partenaires.
    Discrets par principe : signalés comme annonces, pas de fenêtre surgissante,
    défilement au doigt sur mobile, et le visiteur peut les masquer pendant 7 jours.

    <x-ms.annonces emplacement="accueil" />   (accueil | actualites | tournoi)
    <x-ms.annonces emplacement="actualites" format="colonne" />  (pour une colonne latérale)
--}}
@props(['emplacement', 'format' => 'bande', 'max' => 6, 'tournoi' => null])
@php
    $annonces = \App\Models\Annonce::visibles($emplacement)
        ->when($tournoi, fn ($q) => $q->where(fn ($q) => $q->whereNull('tournoi_id')->orWhere('tournoi_id', $tournoi->id)))
        ->take($format === 'colonne' ? 2 : $max)->get();
@endphp
@if ($annonces->isNotEmpty())
<section
    x-data="{ masque: (() => { try { return Number(localStorage.getItem('ms-annonces-masquees') || 0) > Date.now() } catch (e) { return false } })() }"
    x-show="! masque" x-cloak
    aria-label="Annonces"
    {{ $attributes->merge(['class' => $format === 'colonne' ? '' : 'py-10']) }}>
    <div class="{{ $format === 'colonne' ? '' : 'mx-auto max-w-6xl px-4 sm:px-6' }}">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-sm font-semibold text-ms-gris">À ne pas manquer <span class="ml-1 rounded bg-ms-ligne/70 px-1.5 py-0.5 text-[11px] font-medium">Annonces</span></h2>
            <button type="button" class="ms-focus rounded text-xs text-ms-gris underline-offset-2 hover:underline"
                x-on:click="masque = true; try { localStorage.setItem('ms-annonces-masquees', Date.now() + 7 * 864e5) } catch (e) {}">
                Masquer
            </button>
        </div>

        <div class="{{ $format === 'colonne' ? 'grid gap-3' : 'ms-defile -mx-4 flex snap-x snap-mandatory gap-3 overflow-x-auto px-4 pb-1 sm:mx-0 sm:grid sm:grid-cols-2 sm:overflow-visible sm:px-0 lg:grid-cols-3' }}">
            @foreach ($annonces as $an)
                @php $lien = $an->lien ? route('annonces.clic', $an) : null; @endphp
                <article class="{{ $format === 'colonne' ? '' : 'w-[82%] shrink-0 snap-start sm:w-auto' }} group relative flex overflow-hidden rounded-2xl bg-white ring-1 ring-ms-ligne transition hover:ring-ms-bleu/40">
                    <div class="relative w-28 shrink-0 overflow-hidden sm:w-32">
                        @if ($an->image)
                            <img src="{{ asset('storage/'.$an->image) }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover">
                        @else
                            {{-- Visuel par défaut : bandes aux couleurs Mondialito --}}
                            <div class="absolute inset-0 bg-ms-navy" aria-hidden="true">
                                <div class="absolute -left-6 top-0 h-full w-10 -skew-x-12 bg-ms-bleu"></div>
                                <div class="absolute left-8 top-0 h-full w-3 -skew-x-12 bg-ms-jaune"></div>
                                <img src="{{ asset('images/logo-blanc.png') }}" alt="" class="absolute bottom-3 right-2 w-16 opacity-80">
                            </div>
                        @endif
                    </div>
                    <div class="flex min-w-0 flex-1 flex-col p-4">
                        @if ($an->annonceur)<p class="truncate text-xs text-ms-gris">{{ $an->annonceur }}</p>@endif
                        <h3 class="mt-0.5 font-semibold leading-snug">
                            @if ($lien)
                                <a href="{{ $lien }}" target="_blank" rel="sponsored noopener" class="ms-focus after:absolute after:inset-0">{{ $an->titre }}</a>
                            @else
                                {{ $an->titre }}
                            @endif
                        </h3>
                        @if ($an->texte)<p class="mt-1 line-clamp-2 text-sm text-ms-gris">{{ $an->texte }}</p>@endif
                        @if ($lien)
                            <span class="mt-auto pt-3 text-sm font-semibold text-ms-bleu group-hover:underline">{{ $an->libelle_bouton ?: 'En savoir plus' }}</span>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
