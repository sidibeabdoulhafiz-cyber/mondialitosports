@props(['nom', 'libelle', 'type' => 'text', 'valeur' => null, 'aide' => null, 'lien' => null])
{{-- Champ des pages de connexion : grand, lisible, erreur juste en dessous, œil pour voir le mot de passe. --}}
@php $erreur = $errors->first($nom); $id = 'champ-'.$nom; @endphp
<div @if ($type === 'password') x-data="{ voir: false }" @endif>
    <div class="flex items-baseline justify-between gap-3">
        <label for="{{ $id }}" class="text-sm font-semibold text-ms-navy">{{ $libelle }}</label>
        {{ $lien }}
    </div>
    <div class="relative mt-1.5">
        <input id="{{ $id }}" name="{{ $nom }}"
            @if ($type === 'password') x-bind:type="voir ? 'text' : 'password'" type="password" @else type="{{ $type }}" @endif
            @if ($type !== 'password' && $valeur !== null) value="{{ $valeur }}" @endif
            @if ($erreur) aria-invalid="true" aria-describedby="{{ $id }}-erreur" @elseif ($aide) aria-describedby="{{ $id }}-aide" @endif
            {{ $attributes->class([
                'block w-full rounded-2xl border bg-white px-4 py-3.5 text-base text-ms-navy placeholder:text-ms-gris/60 transition',
                'focus:border-ms-bleu focus:outline-none focus:ring-4 focus:ring-ms-bleu/15',
                'border-red-400 bg-red-50/40' => $erreur,
                'border-ms-ligne' => ! $erreur,
                'pr-14' => $type === 'password',
            ]) }}>
        @if ($type === 'password')
            <button type="button" x-on:click="voir = !voir" class="ms-focus absolute inset-y-0 right-1.5 my-auto grid size-11 place-items-center rounded-xl text-ms-gris hover:text-ms-navy"
                x-bind:aria-label="voir ? 'Cacher le mot de passe' : 'Afficher le mot de passe'" aria-label="Afficher le mot de passe">
                <svg x-show="!voir" class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="voir" x-cloak class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.4 5.2A10 10 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6C3.8 8.5 2 12 2 12s3.5 7 10 7c1.7 0 3.2-.4 4.5-1"/></svg>
            </button>
        @endif
    </div>
    @if ($erreur)
        <p id="{{ $id }}-erreur" class="mt-1.5 text-sm font-medium text-red-600">{{ $erreur }}</p>
    @elseif ($aide)
        <p id="{{ $id }}-aide" class="mt-1.5 text-xs text-ms-gris">{{ $aide }}</p>
    @endif
</div>
