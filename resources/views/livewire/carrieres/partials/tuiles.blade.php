{{-- $tuiles : [[libellé, valeur], …] --}}
<dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
    @foreach ($tuiles as [$libelle, $valeur])
        <div class="rounded-2xl bg-white/10 px-4 py-3">
            <dt class="text-xs font-semibold uppercase tracking-wide text-white/70">{{ $libelle }}</dt>
            <dd class="ms-titre mt-1 text-3xl tabular-nums">{{ $valeur }}</dd>
        </div>
    @endforeach
</dl>
