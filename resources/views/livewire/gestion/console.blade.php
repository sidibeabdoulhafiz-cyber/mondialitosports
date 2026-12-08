@php
    $s = $m->statut?->value;
    $joue = in_array($s, ['encours', 'termine'], true);
    $bloque = $validee || $autre;
    $t = $saisie['type'] ?? null;
    $titres = ['but' => 'But', 'carton' => 'Carton', 'remplacement' => 'Remplacement', 'incident' => 'Incident',
        'annuler_but' => 'Annuler ce but', 'annuler_carton' => 'Annuler ce carton', 'terminer' => 'Fin du match', 'rapport' => 'Rapport du match'];
    $champ = 'min-h-11 w-full rounded-xl border border-ms-ligne bg-white px-3 text-base focus:border-ms-bleu focus:ring-2 focus:ring-ms-bleu/30';
@endphp
<div class="mx-auto max-w-4xl space-y-4" wire:poll.20s.visible>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <x-ms.retour :secours="route('gestion.matchs')" libelle="Mes matchs" />
        <a href="{{ route('gestion.match.pdf', $m) }}" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M6 9V3h12v6M6 18H4a1 1 0 0 1-1-1v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6a1 1 0 0 1-1 1h-2M6 14h12v7H6z"/></svg>
            Feuille PDF à imprimer
        </a>
        <a href="{{ route('gestion.match.fiche', $m) }}" target="_blank" rel="noopener" class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-[#F3F5FC]">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h1M8 13h1M12 9h4M12 13h4"/></svg>
            Fiche à cocher
        </a>
        <a href="{{ route('gestion.match.verifier', $m) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-2 rounded-full bg-ms-navy px-4 text-sm font-bold text-white hover:bg-ms-bleu">
            <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" aria-hidden="true"><path d="M4 8h3l2-3h6l2 3h3v11H4zM12 17a4 4 0 1 0 0-8 4 4 0 0 0 0 8z"/></svg>
            Vérifier par photo
        </a>
    </div>

    {{-- Tableau d'affichage --}}
    <section class="overflow-hidden rounded-3xl bg-ms-navy text-white" aria-label="Score">
        <div class="flex items-center justify-between gap-3 px-5 pt-4 text-sm">
            <span class="truncate font-semibold text-white/80">{{ $m->tournoi?->nom }} · {{ $m->poule?->nom ?? $m->libelleTour() }}</span>
            <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-bold {{ $s === 'encours' ? 'bg-green-500 text-white' : 'bg-white/15' }}">{{ $validee ? 'Feuille validée' : $m->statut?->label() }}</span>
        </div>
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 px-4 py-5 sm:px-8">
            <p class="truncate text-right text-base font-bold sm:text-2xl">{{ $m->equipeDomicile?->nom ?? 'À déterminer' }}</p>
            <p class="ms-score text-center text-5xl leading-none text-ms-jaune" aria-live="polite">
                @if ($joue){{ (int) $m->score_domicile }}<span class="mx-1 text-white/40">-</span>{{ (int) $m->score_exterieur }}@else VS @endif
            </p>
            <p class="truncate text-base font-bold sm:text-2xl">{{ $m->equipeExterieur?->nom ?? 'À déterminer' }}</p>
        </div>
        @if ($m->texteTirsAuBut())
            <p class="-mt-2 pb-3 text-center text-sm font-semibold text-ms-jaune">{{ $m->texteTirsAuBut() }}</p>
        @endif
        @unless ($validee)
            <div class="flex flex-wrap gap-2 border-t border-white/10 p-3">
                @if (in_array($s, ['planifie', 'reporte'], true))
                    <button type="button" wire:click="demarrer" @disabled($bloque) class="ms-focus min-h-12 flex-1 rounded-full bg-green-500 px-5 font-bold disabled:opacity-50">Coup d’envoi</button>
                @endif
                @if ($s === 'encours')
                    <button type="button" wire:click="ouvrir('terminer')" @disabled($bloque) class="ms-focus min-h-12 flex-1 rounded-full bg-ms-jaune px-5 font-bold text-ms-navy disabled:opacity-50">Fin du match</button>
                @endif
                @if ($joue)
                    <button type="button" wire:click="ouvrir('remplacement')" @disabled($bloque) class="ms-focus min-h-12 rounded-full px-4 text-sm font-semibold ring-1 ring-white/30 disabled:opacity-50">Remplacement</button>
                @endif
                <button type="button" wire:click="ouvrir('incident')" @disabled($bloque) class="ms-focus min-h-12 rounded-full px-4 text-sm font-semibold ring-1 ring-white/30 disabled:opacity-50">Incident</button>
                <button type="button" wire:click="ouvrir('rapport')" @disabled($bloque) class="ms-focus min-h-12 rounded-full px-4 text-sm font-semibold ring-1 ring-white/30 disabled:opacity-50">Rapport</button>
            </div>
        @endunless
    </section>

    {{-- Qui a la main --}}
    @if ($validee)
        <p class="rounded-2xl bg-green-50 p-4 text-sm text-green-900 ring-1 ring-green-600/20">La feuille est validée par l’administration : plus aucune saisie n’est possible ici. Une correction se demande à l’administration.</p>
    @elseif ($autre)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-amber-50 p-4 text-sm text-amber-900 ring-1 ring-amber-600/20" role="status">
            <p class="min-w-0 flex-1"><strong>{{ $autre->name }}</strong> tient la feuille jusqu’à {{ $m->operateur_jusqua->format('H\hi') }}. Vous pourrez saisir quand il rendra la main ou à l’expiration.</p>
            <button type="button" wire:click="prendreLaMain" class="ms-focus min-h-11 rounded-full bg-white px-4 font-semibold ring-1 ring-amber-600/30">Réessayer</button>
        </div>
    @elseif ($operateur)
        <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-ms-fond p-3 text-sm">
            <p class="min-w-0 flex-1">Vous avez la main jusqu’à {{ $m->operateur_jusqua->format('H\hi') }} (prolongée à chaque saisie).</p>
            <button type="button" wire:click="rendreLaMain" class="ms-focus min-h-11 rounded-full px-4 font-semibold ring-1 ring-ms-ligne">Rendre la main</button>
        </div>
    @endif

    @if ($erreur && ! $saisie)
        <p class="rounded-2xl bg-red-50 p-4 text-sm font-semibold text-red-800 ring-1 ring-red-600/20" role="alert">{{ $erreur }}</p>
    @endif

    {{-- Faits du match --}}
    @if ($faits->isNotEmpty())
        <section class="ms-carte p-4" aria-labelledby="titre-faits">
            <h2 id="titre-faits" class="mb-2 font-bold">Faits du match</h2>
            <ul class="divide-y divide-ms-ligne text-sm">
                @foreach ($faits as $f)
                    @php $o = $f['objet']; $sorte = $o->type?->value ?? $o->type; @endphp
                    <li class="flex min-h-11 items-center gap-3 py-1.5" wire:key="fait-{{ $f['genre'] }}-{{ $o->id }}">
                        <span class="w-9 shrink-0 tabular-nums text-ms-gris">{{ $o->minute !== null ? $o->minute.'’' : '–' }}</span>
                        @if ($f['genre'] === 'but')
                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-bold text-green-800">{{ ['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'CSC'][$sorte] ?? 'But' }}</span>
                        @else
                            <span class="inline-block h-4 w-3 rounded-sm {{ $sorte === 'jaune' ? 'bg-yellow-400' : 'bg-red-600' }}" aria-label="Carton {{ $sorte === 'jaune' ? 'jaune' : 'rouge' }}"></span>
                        @endif
                        <span class="min-w-0 flex-1 truncate">{{ $o->joueur?->prenom }} {{ $o->joueur?->nom }}</span>
                        @unless ($bloque)
                            <button type="button" wire:click="ouvrir('annuler_{{ $f['genre'] }}', null, {{ $o->id }})" class="ms-focus min-h-11 rounded-full px-3 text-xs font-semibold text-red-700 ring-1 ring-red-200">Annuler</button>
                        @endunless
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Effectifs : un geste par joueur --}}
    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($cotes as $c)
            <section class="ms-carte p-4" aria-label="{{ $c['equipe']->nom }}">
                <h2 class="mb-2 font-bold">{{ $c['equipe']->nom }}</h2>
                <ul class="divide-y divide-ms-ligne">
                    @forelse ($c['joueurs'] as $j)
                        <li class="flex min-h-12 items-center gap-2 py-1" wire:key="j-{{ $j->id }}">
                            <span class="w-7 shrink-0 text-center text-sm font-semibold tabular-nums text-ms-gris">{{ $j->dorsard ?? '-' }}</span>
                            <span class="min-w-0 flex-1 truncate text-sm font-medium">{{ $j->prenom }} {{ $j->nom }}</span>
                            @if ($joue && ! $bloque)
                                <button type="button" wire:click="ouvrir('but', {{ $j->id }})" class="ms-focus min-h-11 rounded-full bg-green-600 px-3 text-sm font-bold text-white">But</button>
                                <button type="button" wire:click="ouvrir('carton', {{ $j->id }})" class="ms-focus min-h-11 rounded-full bg-yellow-400 px-3 text-sm font-bold text-ms-navy">Carton</button>
                            @endif
                        </li>
                    @empty
                        <li class="py-3 text-sm text-ms-gris">Aucun joueur dans cet effectif.</li>
                    @endforelse
                </ul>
            </section>
        @empty
            <p class="ms-carte p-5 text-sm text-ms-gris">Les deux équipes de ce match ne sont pas encore connues.</p>
        @endforelse
    </div>
    @if (! $joue && ! $validee)
        <p class="text-center text-sm text-ms-gris">Les boutons « But » et « Carton » apparaissent au coup d’envoi.</p>
    @endif

    {{-- Journal --}}
    <details class="ms-carte p-4">
        <summary class="cursor-pointer font-bold">Journal du match</summary>
        <ul class="mt-2 divide-y divide-ms-ligne text-sm">
            @forelse ($journal as $e)
                <li class="py-2">
                    <span class="tabular-nums text-ms-gris">{{ $e->created_at->format('H:i') }}</span> ·
                    <strong>{{ $e->libelle() }}</strong>
                    @if ($e->minute !== null) · {{ $e->minute }}’@endif
                    @if ($e->joueur) · {{ $e->joueur->prenom }} {{ $e->joueur->nom }}@endif
                    @if ($e->joueurEntrant) → {{ $e->joueurEntrant->prenom }} {{ $e->joueurEntrant->nom }}@endif
                    @if ($e->details) · {{ $e->details }}@endif
                    @if ($e->motif) · <em>motif : {{ $e->motif }}</em>@endif
                    <span class="text-ms-gris">— {{ $e->auteur?->name ?? 'Système' }}</span>
                </li>
            @empty
                <li class="py-2 text-ms-gris">Rien pour l’instant.</li>
            @endforelse
        </ul>
    </details>

    {{-- Fenêtre de saisie --}}
    @if ($saisie)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-ms-navy/60 p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true" aria-labelledby="titre-saisie" wire:key="saisie-{{ $jeton }}">
            <form wire:submit="enregistrer" class="max-h-[90vh] w-full max-w-md space-y-4 overflow-y-auto rounded-t-3xl bg-white p-5 sm:rounded-3xl">
                <div class="flex items-start justify-between gap-3">
                    <h2 id="titre-saisie" class="ms-titre text-2xl">{{ $titres[$t] ?? 'Saisie' }}@if ($joueurSaisi && in_array($t, ['but', 'carton'], true)) · {{ $joueurSaisi->prenom }} {{ $joueurSaisi->nom }}@endif</h2>
                    <button type="button" wire:click="fermer" class="ms-focus grid size-11 shrink-0 place-items-center rounded-full ring-1 ring-ms-ligne" aria-label="Fermer">✕</button>
                </div>

                @if ($t === 'but')
                    <fieldset class="grid grid-cols-3 gap-2"><legend class="sr-only">Type de but</legend>
                        @foreach (['normal' => 'But', 'penalty' => 'Penalty', 'csc' => 'Contre son camp'] as $v => $l)
                            <label class="flex min-h-12 cursor-pointer items-center justify-center rounded-xl text-center text-sm font-semibold ring-1 ring-ms-ligne has-[:checked]:bg-ms-navy has-[:checked]:text-white"><input type="radio" wire:model="saisie.sorte" value="{{ $v }}" class="sr-only">{{ $l }}</label>
                        @endforeach
                    </fieldset>
                @elseif ($t === 'carton')
                    <fieldset class="grid grid-cols-3 gap-2"><legend class="sr-only">Carton</legend>
                        @foreach (['jaune' => 'Jaune', 'jaune_rouge' => '2e jaune', 'rouge' => 'Rouge'] as $v => $l)
                            <label class="flex min-h-12 cursor-pointer items-center justify-center rounded-xl text-sm font-semibold ring-1 ring-ms-ligne has-[:checked]:bg-ms-navy has-[:checked]:text-white"><input type="radio" wire:model="saisie.sorte" value="{{ $v }}" class="sr-only">{{ $l }}</label>
                        @endforeach
                    </fieldset>
                    <label class="block text-sm font-semibold">Motif (facultatif)<input type="text" wire:model="saisie.raison" maxlength="120" class="{{ $champ }} mt-1"></label>
                @elseif ($t === 'remplacement')
                    @foreach (['joueur' => 'Joueur qui sort', 'entrant' => 'Joueur qui entre'] as $cle => $l)
                        <label class="block text-sm font-semibold">{{ $l }}
                            <select wire:model="saisie.{{ $cle }}" required class="{{ $champ }} mt-1">
                                <option value="">Choisir…</option>
                                @foreach ($cotes as $c)
                                    <optgroup label="{{ $c['equipe']->nom }}">
                                        @foreach ($c['joueurs'] as $j)<option value="{{ $j->id }}">{{ $j->dorsard !== null ? $j->dorsard.' · ' : '' }}{{ $j->prenom }} {{ $j->nom }}</option>@endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </label>
                    @endforeach
                @elseif ($t === 'incident')
                    <label class="block text-sm font-semibold">Équipe concernée (facultatif)
                        <select wire:model="saisie.equipe" class="{{ $champ }} mt-1"><option value="">Aucune en particulier</option>@foreach ($cotes as $c)<option value="{{ $c['equipe']->id }}">{{ $c['equipe']->nom }}</option>@endforeach</select>
                    </label>
                    <label class="block text-sm font-semibold">Ce qui s’est passé<textarea wire:model="saisie.details" required maxlength="500" rows="3" class="{{ $champ }} mt-1 py-2"></textarea></label>
                @elseif (in_array($t, ['annuler_but', 'annuler_carton'], true))
                    <p class="text-sm text-ms-gris">Rien n’est effacé : la saisie reste au journal comme « annulée », avec votre nom et le motif.</p>
                    <label class="block text-sm font-semibold">Motif @if ($s !== 'termine')<span class="font-normal text-ms-gris">(facultatif)</span>@endif
                        <input type="text" wire:model="saisie.motif" maxlength="250" @required($s === 'termine') placeholder="{{ $s === 'termine' ? '' : 'Erreur de saisie' }}" class="{{ $champ }} mt-1">
                    </label>
                @elseif ($t === 'terminer')
                    <p class="text-sm">Score final : <strong>{{ (int) $m->score_domicile }} - {{ (int) $m->score_exterieur }}</strong>. Il compte au classement dès maintenant.</p>
                    @if ($m->exigeVainqueur() && $m->estNul())
                        <p class="text-sm font-semibold text-amber-800">Match nul à élimination directe : saisissez les tirs au but.</p>
                        <div class="grid grid-cols-2 gap-3">
                            <label class="block text-sm font-semibold">{{ $m->equipeDomicile?->nom }}<input type="number" min="0" max="50" wire:model="saisie.tab_domicile" required class="{{ $champ }} mt-1"></label>
                            <label class="block text-sm font-semibold">{{ $m->equipeExterieur?->nom }}<input type="number" min="0" max="50" wire:model="saisie.tab_exterieur" required class="{{ $champ }} mt-1"></label>
                        </div>
                    @endif
                @elseif ($t === 'rapport')
                    <label class="block text-sm font-semibold">Observations pour l’administration<textarea wire:model="saisie.texte" maxlength="5000" rows="6" class="{{ $champ }} mt-1 py-2"></textarea></label>
                @endif

                @if (in_array($t, ['but', 'carton', 'remplacement', 'incident'], true))
                    <label class="block text-sm font-semibold">Minute (facultatif)<input type="number" inputmode="numeric" min="0" max="130" wire:model="saisie.minute" class="{{ $champ }} mt-1"></label>
                @endif

                @if ($erreur)
                    <p class="rounded-xl bg-red-50 p-3 text-sm font-semibold text-red-800" role="alert">{{ $erreur }}</p>
                @endif
                @error('saisie.*')<p class="text-sm text-red-700">{{ $message }}</p>@enderror

                <button type="submit" class="ms-focus min-h-12 w-full rounded-full bg-ms-navy px-6 font-bold text-white">
                    <span wire:loading.remove wire:target="enregistrer">Enregistrer</span>
                    <span wire:loading wire:target="enregistrer">Enregistrement…</span>
                </button>
            </form>
        </div>
    @endif
</div>
