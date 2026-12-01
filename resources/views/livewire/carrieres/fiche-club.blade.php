<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <a href="{{ route('carrieres', ['voir' => 'equipes']) }}" wire:navigate class="text-sm text-white/70 hover:text-white">← Statistiques et carrières</a>
            <div class="mt-4 flex items-center gap-4">
                @if ($club->logo)<img src="{{ asset('storage/'.$club->logo) }}" alt="" class="size-20 rounded-2xl bg-white object-contain p-1">@endif
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wide text-ms-jaune">Bilan de l’équipe</p>
                    <h1 class="ms-titre text-4xl sm:text-5xl">{{ $club->nom }}</h1>
                </div>
            </div>
            <div class="mt-6">
                @include('livewire.carrieres.partials.tuiles', ['tuiles' => [
                    ['Participations', $totaux['equipes']], ['Matchs (G-N-P)', $totaux['joues'].' ('.$totaux['gagnes'].'-'.$totaux['nuls'].'-'.$totaux['perdus'].')'],
                    ['Buts pour / contre', $totaux['bp'].' / '.$totaux['bc']], ['Titres', $totaux['titres']],
                ]])
            </div>
        </div>
    </header>
    <div class="mx-auto grid max-w-6xl gap-6 px-4 py-8 sm:px-6 lg:grid-cols-[1fr_320px]">
        <section class="ms-carte min-w-0 p-5" aria-labelledby="t-bilan">
            <h2 id="t-bilan" class="ms-titre text-2xl">Tournoi par tournoi</h2>
            <div class="mt-3">@include('livewire.carrieres.partials.bilan', ['bilan' => $bilan])</div>
            <h3 class="mt-6 font-bold">Encadrement</h3>
            <ul class="mt-2 space-y-1 text-sm">
                @foreach ($bilan as $l)
                    <li wire:key="enc-{{ $l['equipe']->id }}"><span class="text-ms-gris">{{ $l['tournoi']->nom }} :</span>
                        @if ($l['equipe']->userPresident)président <a href="{{ route('carrieres.president', $l['equipe']->userPresident->id) }}" wire:navigate class="ms-lien">{{ $l['equipe']->userPresident->name }}</a>@endif
                        @if ($l['equipe']->entraineur) · entraîneur <a href="{{ route('carrieres.entraineur', $l['equipe']->entraineur) }}" wire:navigate class="ms-lien">{{ $l['equipe']->entraineur->nomComplet() }}</a>@endif
                    </li>
                @endforeach
            </ul>
        </section>
        <div class="space-y-6">
        <aside class="ms-carte h-fit p-5" aria-labelledby="t-buteurs">
            <h2 id="t-buteurs" class="ms-titre text-xl">Meilleurs buteurs de l’équipe</h2>
            <ol class="mt-3 space-y-2">
                @forelse ($buteurs as $i => $b)
                    <li class="flex items-baseline gap-3" wire:key="bt-{{ $b->id }}">
                        <span class="w-5 text-sm tabular-nums text-ms-gris">{{ $i + 1 }}.</span>
                        <a href="{{ route('carrieres.joueur', $b->slug) }}" wire:navigate class="ms-lien min-w-0 flex-1 font-semibold">{{ trim($b->prenom.' '.$b->nom) }}</a>
                        <span class="text-sm font-bold tabular-nums">{{ $b->buts }}</span>
                    </li>
                @empty
                    <li class="text-sm text-ms-gris">Aucun but enregistré pour le moment.</li>
                @endforelse
            </ol>
        </aside>
        @include('livewire.carrieres.partials.csc', ['csc' => $csc, 'cle' => 'club', 'avecTournoi' => true])
        </div>
    </div>
</div>
