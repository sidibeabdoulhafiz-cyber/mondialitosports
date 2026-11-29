@props(['titre', 'sousTitre' => null])
<div class="mb-6 flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        <h1 class="ms-titre text-[clamp(1.75rem,6vw,2.5rem)] leading-tight">{{ $titre }}</h1>
        @if ($sousTitre)<p class="mt-1 text-ms-gris">{{ $sousTitre }}</p>@endif
    </div>
    {{ $slot }}
</div>
