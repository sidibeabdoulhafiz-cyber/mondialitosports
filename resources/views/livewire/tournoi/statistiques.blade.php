<div class="mx-auto max-w-6xl px-4 py-6 sm:px-6 sm:py-10">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <h1 class="ms-titre text-3xl sm:text-4xl">Statistiques</h1>
        <a href="{{ route('carrieres') }}" wire:navigate class="ms-lien text-sm font-semibold">Carrières de tous les tournois →</a>
    </div>

    <dl class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        @foreach ([['Matchs joués', $s['chiffres']['matchs']], ['Buts', $s['chiffres']['buts']], ['Buts par match', $s['chiffres']['moyenne'] !== null ? str_replace('.', ',', (string) $s['chiffres']['moyenne']) : '—'],
            ['Cartons jaunes', $s['chiffres']['jaunes']], ['Cartons rouges', $s['chiffres']['rouges']], ['Contre son camp', $s['chiffres']['csc']]] as [$lib, $val])
            <div class="rounded-2xl bg-white p-4 ring-1 ring-ms-ligne">
                <dt class="text-xs font-semibold text-ms-gris">{{ $lib }}</dt>
                <dd class="ms-titre mt-1 text-2xl tabular-nums">{{ $val }}</dd>
            </div>
        @endforeach
    </dl>

    <div class="mt-6 grid gap-5 lg:grid-cols-2">
        <section class="ms-carte p-5" aria-labelledby="t-buteurs">
            <h2 id="t-buteurs" class="ms-titre text-xl">Meilleurs buteurs</h2>
            <ol class="mt-3 space-y-2">
                @forelse ($s['buteurs'] as $i => $b)
                    <li class="flex items-baseline gap-3" wire:key="bt-{{ $b->id }}">
                        <span class="w-5 text-sm tabular-nums text-ms-gris">{{ $i + 1 }}.</span>
                        <a href="{{ route('carrieres.joueur', $b->slug) }}" wire:navigate class="ms-lien min-w-0 flex-1 truncate font-semibold">{{ trim($b->prenom.' '.$b->nom) }}</a>
                        <span class="font-bold tabular-nums">{{ $b->buts }}</span>
                    </li>
                @empty
                    <li class="text-sm text-ms-gris">{{ $s['chiffres']['inconnus'] ? 'Buteurs pas encore connus.' : 'Aucun but enregistré pour le moment.' }}</li>
                @endforelse
            </ol>
            @if ($s['chiffres']['inconnus'])
                <p class="mt-3 border-t border-ms-ligne pt-3 text-xs text-ms-gris">{{ $s['chiffres']['inconnus'] }} but{{ $s['chiffres']['inconnus'] > 1 ? 's' : '' }} de ce tournoi n’{{ $s['chiffres']['inconnus'] > 1 ? 'ont' : 'a' }} pas encore de buteur connu : {{ $s['chiffres']['inconnus'] > 1 ? 'ils comptent' : 'il compte' }} dans les scores et les classements.</p>
            @endif
        </section>

        @include('livewire.carrieres.partials.csc', ['csc' => $s['csc'], 'cle' => 'tournoi'])

        @foreach ([['Meilleures attaques', $s['attaques'], fn ($l) => $l['bp'].' buts', 'att'], ['Meilleures défenses', $s['defenses'], fn ($l) => $l['bc'].' encaissé'.($l['bc'] > 1 ? 's' : '').' en '.$l['joues'].' match'.($l['joues'] > 1 ? 's' : ''), 'def']] as [$titre, $liste, $valeur, $k])
            <section class="ms-carte p-5" aria-labelledby="t-{{ $k }}">
                <h2 id="t-{{ $k }}" class="ms-titre text-xl">{{ $titre }}</h2>
                <ol class="mt-3 space-y-2">
                    @forelse ($liste as $i => $l)
                        <li class="flex items-baseline gap-3" wire:key="{{ $k }}-{{ $l['equipe']->id }}">
                            <span class="w-5 text-sm tabular-nums text-ms-gris">{{ $i + 1 }}.</span>
                            <span class="min-w-0 flex-1 truncate font-semibold">@if ($l['equipe']->club)<a href="{{ route('carrieres.club', $l['equipe']->club) }}" wire:navigate class="ms-lien">{{ $l['equipe']->nom }}</a>@else{{ $l['equipe']->nom }}@endif</span>
                            <span class="text-sm font-bold tabular-nums">{{ $valeur($l) }}</span>
                        </li>
                    @empty
                        <li class="text-sm text-ms-gris">Pas encore de match terminé.</li>
                    @endforelse
                </ol>
            </section>
        @endforeach

        <section class="ms-carte p-5 lg:col-span-2" aria-labelledby="t-discipline">
            <h2 id="t-discipline" class="ms-titre text-xl">Discipline (cartons par équipe)</h2>
            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                @forelse ($s['discipline'] as $l)
                    <li class="flex items-center gap-3 rounded-xl bg-ms-fond px-3 py-2" wire:key="dis-{{ $l['equipe']?->id }}">
                        <span class="min-w-0 flex-1 truncate font-semibold">{{ $l['equipe']?->nom }}</span>
                        <span class="inline-flex items-center gap-1 text-sm tabular-nums"><span class="inline-block h-4 w-3 rounded-sm bg-ms-jaune" aria-hidden="true"></span>{{ $l['jaunes'] }}<span class="sr-only"> jaunes</span></span>
                        <span class="inline-flex items-center gap-1 text-sm tabular-nums"><span class="inline-block h-4 w-3 rounded-sm bg-ms-direct" aria-hidden="true"></span>{{ $l['rouges'] }}<span class="sr-only"> rouges</span></span>
                    </li>
                @empty
                    <li class="text-sm text-ms-gris">Aucun carton.</li>
                @endforelse
            </ul>
        </section>
    </div>
</div>
