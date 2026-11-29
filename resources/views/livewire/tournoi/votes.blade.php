<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6 sm:py-12">
    <h1 class="ms-titre text-4xl">Votes et distinctions</h1>
    <p class="mt-2 max-w-2xl text-ms-gris">Votre voix compte pour récompenser les talents du tournoi.</p>
    <div class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($votes as $v)
            @php $etat = $v->etat(); @endphp
            <a href="{{ route('votes.show', $v) }}" wire:navigate wire:key="v-{{ $v->id }}" class="ms-carte ms-focus flex flex-col overflow-hidden p-5 hover:ring-ms-bleu/40">
                @if ($v->image)<img src="{{ asset('storage/'.$v->image) }}" alt="" loading="lazy" decoding="async" class="-mx-5 -mt-5 mb-4 aspect-[16/9] w-[calc(100%+2.5rem)] max-w-none object-cover">@endif
                <p class="text-xs font-semibold {{ $etat === 'ouvert' ? 'text-ms-bleu' : 'text-ms-gris' }}">{{ ['ouvert' => 'Vote ouvert', 'a_venir' => 'Bientôt', 'clos' => 'Vote terminé'][$etat] }}</p>
                <h2 class="mt-2 text-lg font-bold leading-snug">{{ $v->titre }}</h2>
                <p class="mt-auto pt-4 text-sm"><span class="font-semibold">{{ $v->candidats_count }} candidats</span> · {{ $v->estGratuit() ? 'Gratuit' : $v->prixFormate().' la voix' }}</p>
            </a>
        @empty
            <p class="ms-carte px-6 py-10 text-center text-ms-gris sm:col-span-2 lg:col-span-3">Aucun vote pour ce tournoi.</p>
        @endforelse
    </div>
</div>
