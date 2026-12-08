<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <a href="{{ route('carrieres') }}" wire:navigate class="text-sm text-white/70 hover:text-white">← Statistiques et carrières</a>
            <div class="mt-4 flex items-center gap-4">
                @if ($sportif->photo)
                    <img src="{{ asset('storage/'.$sportif->photo) }}" alt="" class="size-20 rounded-full object-cover ring-2 ring-white/40">
                @endif
                <div>
                    <p class="text-sm font-semibold uppercase tracking-wide text-ms-jaune">Carrière</p>
                    <h1 class="ms-titre text-4xl sm:text-5xl">{{ $sportif->nomComplet() }}</h1>
                </div>
            </div>
            <div class="mt-6">
                @include('livewire.carrieres.partials.tuiles', ['tuiles' => [
                    ['Tournois', $c['totaux']['tournois']], ['Buts', $c['totaux']['buts'].($c['totaux']['csc'] ? ' (+'.$c['totaux']['csc'].' csc)' : '')],
                    ['Cartons J / R', $c['totaux']['jaunes'].' / '.$c['totaux']['rouges']], ['Titres', $c['totaux']['titres']],
                ]])
            </div>
        </div>
    </header>
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <section class="ms-carte p-5" aria-labelledby="t-parcours">
            <h2 id="t-parcours" class="ms-titre text-2xl">Parcours, tournoi par tournoi</h2>
            {{-- Téléphone : une carte par tournoi --}}
            <ul class="mt-4 space-y-3 sm:hidden">
                @foreach ($c['saisons'] as $l)
                    <li class="rounded-2xl bg-ms-fond p-4" wire:key="sm-{{ $l['fiche']->id }}">
                        <a href="{{ route('tournois.show', $l['tournoi']) }}" wire:navigate class="ms-lien block font-bold leading-snug">{{ $l['tournoi']->nom }}</a>
                        <p class="mt-0.5 text-sm text-ms-gris">
                            @if ($l['tournoi']->date_debut){{ $l['tournoi']->date_debut->translatedFormat('F Y') }} · @endif
                            @if ($l['equipe']->club)<a href="{{ route('carrieres.club', $l['equipe']->club) }}" wire:navigate class="ms-lien">{{ $l['equipe']->nom }}</a>@else{{ $l['equipe']->nom }}@endif
                            @if ($l['fiche']->dorsard !== null) · n° {{ $l['fiche']->dorsard }}@endif
                        </p>
                        <dl class="mt-3 grid grid-cols-5 gap-1.5 text-center">
                            @foreach ([['Buts', $l['buts']], ['Csc', $l['csc']], ['Jaunes', $l['jaunes']], ['Rouges', $l['rouges']], ['Matchs', $l['matchs_equipe']]] as [$lib, $val])
                                <div class="rounded-xl bg-white py-2 ring-1 ring-ms-ligne">
                                    <dt class="text-[11px] font-semibold uppercase tracking-wide text-ms-gris">{{ $lib }}</dt>
                                    <dd class="ms-titre text-xl tabular-nums">{{ $val }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @if ($l['resultat'] || $l['distinctions'])
                            <p class="mt-3 flex flex-wrap gap-1.5">
                                @if ($l['resultat'])<span class="rounded-full {{ $l['resultat'] === 'Champion' ? 'bg-ms-jaune' : 'bg-white' }} px-2.5 py-0.5 text-xs font-bold text-ms-navy">{{ $l['resultat'] }}</span>@endif
                                @foreach ($l['distinctions'] as $d)<span class="rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-900">{{ $d }}</span>@endforeach
                            </p>
                        @endif
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 hidden overflow-x-auto sm:block">
                <table class="w-full min-w-[620px] text-left text-sm">
                    <thead class="text-xs uppercase tracking-wide text-ms-gris">
                        <tr><th scope="col" class="py-2 pr-3">Tournoi</th><th scope="col" class="pr-3">Équipe</th><th scope="col" class="pr-2 text-right">Buts</th><th scope="col" class="pr-2 text-right" title="Buts contre son camp">CSC</th>
                            <th scope="col" class="pr-2 text-right" title="Cartons jaunes">CJ</th><th scope="col" class="pr-2 text-right" title="Cartons rouges">CR</th>
                            <th scope="col" class="pr-2 text-right" title="Matchs terminés de son équipe">Matchs éq.</th><th scope="col">Résultat · distinctions</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($c['saisons'] as $l)
                            <tr class="border-t border-ms-ligne" wire:key="s-{{ $l['fiche']->id }}">
                                <td class="py-2.5 pr-3"><a href="{{ route('tournois.show', $l['tournoi']) }}" wire:navigate class="ms-lien font-semibold">{{ $l['tournoi']->nom }}</a>
                                    @if ($l['tournoi']->date_debut)<span class="block text-xs text-ms-gris">{{ $l['tournoi']->date_debut->translatedFormat('F Y') }}</span>@endif</td>
                                <td class="pr-3">@if ($l['equipe']->club)<a href="{{ route('carrieres.club', $l['equipe']->club) }}" wire:navigate class="ms-lien">{{ $l['equipe']->nom }}</a>@else{{ $l['equipe']->nom }}@endif
                                    @if ($l['fiche']->dorsard !== null)<span class="text-xs text-ms-gris"> · n° {{ $l['fiche']->dorsard }}</span>@endif</td>
                                <td class="pr-2 text-right font-bold tabular-nums">{{ $l['buts'] }}</td>
                                <td class="pr-2 text-right tabular-nums">{{ $l['csc'] }}</td>
                                <td class="pr-2 text-right tabular-nums">{{ $l['jaunes'] }}</td>
                                <td class="pr-2 text-right tabular-nums">{{ $l['rouges'] }}</td>
                                <td class="pr-2 text-right tabular-nums">{{ $l['matchs_equipe'] }}</td>
                                <td>
                                    @if ($l['resultat'])<span class="rounded-full {{ $l['resultat'] === 'Champion' ? 'bg-ms-jaune' : 'bg-ms-fond' }} px-2.5 py-0.5 text-xs font-bold text-ms-navy">{{ $l['resultat'] }}</span>@endif
                                    @foreach ($l['distinctions'] as $d)<span class="ml-1 rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-900">{{ $d }}</span>@endforeach
                                    @if (! $l['resultat'] && ! $l['distinctions'])<span class="text-ms-gris">—</span>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-ms-gris">Les buts contre son camp (CSC) sont comptés à part, jamais dans les buts du joueur ; les buts et cartons annulés ne comptent pas. Les statistiques sont conservées par la plateforme même quand le joueur change d’équipe.</p>
        </section>
    </div>
</div>
