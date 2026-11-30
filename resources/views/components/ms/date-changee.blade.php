{{--
    Bandeau « Reporté / Avancé / Horaire modifié » d'un match ou d'un tournoi, avec la date d'origine et le motif.
    compact : une ligne (cartes) ; sinon encadré complet (fiche du match, accueil du tournoi).
--}}
@props(['info', 'compact' => false])
@if ($info)
    @if ($compact)
        <p {{ $attributes->merge(['class' => 'flex items-start gap-2 bg-amber-50 px-4 py-2 text-xs text-amber-950']) }}>
            <svg class="mt-px size-4 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7Zm-2 7h14v11H5V9Zm6 2v4.4l3.3 2 .9-1.6-2.2-1.3V11h-2Z"/></svg>
            <span class="min-w-0">
                <strong class="font-bold">{{ $info['texte'] }}</strong>
                <span class="block text-amber-900/75">{{ $info['initialement'] }}@if ($info['motif']) · {{ $info['motif'] }}@endif</span>
            </span>
        </p>
    @else
        <div role="status" {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-3xl bg-amber-50 p-4 text-amber-950 ring-1 ring-amber-200']) }}>
            <span class="grid size-10 shrink-0 place-items-center rounded-full bg-amber-400 text-ms-navy">
                <svg class="size-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 2v2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-2V2h-2v2H9V2H7Zm-2 7h14v11H5V9Zm6 2v4.4l3.3 2 .9-1.6-2.2-1.3V11h-2Z"/></svg>
            </span>
            <div class="min-w-0">
                <p class="font-bold">{{ $info['texte'] }}</p>
                <p class="text-sm text-amber-900/80">{{ $info['initialement'] }}.</p>
                @if ($info['motif'])
                    <p class="mt-1 text-sm"><span class="font-semibold">Motif :</span> {{ $info['motif'] }}</p>
                @endif
            </div>
        </div>
    @endif
@endif
