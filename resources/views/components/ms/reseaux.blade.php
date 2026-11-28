{{-- Icônes des réseaux sociaux paramétrés dans l'administration (Paramètres). Un réseau sans adresse n'apparaît pas. --}}
@props(['taille' => 'size-10'])
@php $reseaux = collect(config('mondialito.reseaux', []))->filter(); @endphp
@if ($reseaux->isNotEmpty())
    <ul {{ $attributes->merge(['class' => 'flex flex-wrap gap-2']) }} aria-label="Nos réseaux sociaux">
        @foreach ($reseaux as $nom => $url)
            <li><a href="{{ $url }}" target="_blank" rel="noopener me" title="{{ $nom }}" aria-label="Mondialito Sports sur {{ $nom }}"
                class="ms-focus grid {{ $taille }} place-items-center rounded-full ring-1 ring-white/25 transition-colors hover:bg-ms-jaune hover:text-ms-navy hover:ring-ms-jaune">
                <x-ms.icone-reseau :nom="$nom" class="size-5" />
            </a></li>
        @endforeach
    </ul>
@endif
