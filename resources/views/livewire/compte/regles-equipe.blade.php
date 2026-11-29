<div>
    <x-espace.equipe :equipe="$equipe" actif="regles" />

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <section class="rounded-3xl bg-white p-5 ring-1 ring-ms-ligne" aria-labelledby="t-essentiel">
            <h2 id="t-essentiel" class="ms-titre text-xl">L’essentiel du règlement</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($essentiel as $point)
                    <li class="flex gap-2"><span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-bleu"></span><span>{{ $point }}</span></li>
                @endforeach
            </ul>
            @if ($tournoi->reglement_pdf)
                <a href="{{ asset('storage/'.$tournoi->reglement_pdf) }}" target="_blank" rel="noopener" class="ms-focus mt-4 inline-flex min-h-10 items-center rounded-full bg-ms-navy px-4 text-sm font-bold text-white hover:bg-ms-bleu">Règlement complet (PDF)</a>
            @endif
        </section>
        <section class="rounded-3xl bg-white p-5 ring-1 ring-ms-ligne" aria-labelledby="t-effectif">
            <h2 id="t-effectif" class="ms-titre text-xl">Votre effectif et vos licences</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($effectif as $r)
                    <li class="flex gap-2"><span aria-hidden="true" class="mt-1.5 size-1.5 shrink-0 rounded-full bg-ms-bleu"></span><span>{{ $r }}</span></li>
                @endforeach
            </ul>
        </section>
    </div>

    <x-ms.schema-tournoi :tournoi="$tournoi" class="mt-8" />
</div>
