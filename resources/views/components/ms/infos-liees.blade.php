{{-- Communiqués liés à un tournoi ou à un match (changement de date, de lieu…), les plus récents d'abord. --}}
@props(['tournoi' => null, 'match' => null, 'max' => 3])
@php
    $infos = \App\Models\Actualite::publiees()
        ->when($match, fn ($q) => $q->where('fixture_id', $match->id), fn ($q) => $q->where('tournoi_id', $tournoi?->id))
        ->latest('published_at')->take($max)->get();
@endphp
@if ($infos->isNotEmpty())
    <section {{ $attributes->merge(['class' => 'rounded-3xl bg-white p-4 ring-1 ring-ms-ligne']) }} aria-label="Informations">
        <p class="flex items-center gap-2 text-sm font-bold text-ms-bleu">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 11v2a1 1 0 0 0 1 1h2l5 4V6L6 10H4a1 1 0 0 0-1 1Zm13-3a5 5 0 0 1 0 8"/></svg>
            Information{{ $infos->count() > 1 ? 's' : '' }} {{ $match ? 'sur ce match' : 'du tournoi' }}
        </p>
        <ul class="mt-2 divide-y divide-ms-ligne">
            @foreach ($infos as $a)
                <li>
                    <a href="{{ route('actualites.show', $a->slug) }}" wire:navigate class="ms-focus group flex items-start gap-3 py-2.5">
                        <span class="min-w-0 flex-1">
                            <span class="block font-semibold group-hover:text-ms-bleu">{{ $a->titre }}</span>
                            <span class="mt-0.5 block line-clamp-2 text-sm text-ms-gris">{{ $a->resume }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-ms-gris">{{ $a->published_at?->translatedFormat('j M') }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
