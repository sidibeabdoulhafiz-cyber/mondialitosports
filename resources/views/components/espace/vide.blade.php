@props(['titre', 'lien' => null, 'libelleLien' => null])
<div class="rounded-3xl border border-dashed border-ms-ligne bg-white px-6 py-10 text-center">
    <p class="font-bold">{{ $titre }}</p>
    @if (trim($slot))<p class="mx-auto mt-1 max-w-sm text-sm text-ms-gris">{{ $slot }}</p>@endif
    @if ($lien)
        <a href="{{ $lien }}" wire:navigate class="ms-focus mt-4 inline-flex min-h-11 items-center rounded-full bg-ms-bleu px-5 text-sm font-bold text-white hover:bg-ms-navy">{{ $libelleLien }}</a>
    @endif
</div>
