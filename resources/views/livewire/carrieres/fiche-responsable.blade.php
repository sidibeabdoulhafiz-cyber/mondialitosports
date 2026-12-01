<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6">
            <a href="{{ route('carrieres', ['voir' => $role === 'president' ? 'presidents' : 'entraineurs']) }}" wire:navigate class="text-sm text-white/70 hover:text-white">← Statistiques et carrières</a>
            <p class="mt-4 text-sm font-semibold uppercase tracking-wide text-ms-jaune">{{ $libelle }}</p>
            <h1 class="ms-titre text-4xl sm:text-5xl">{{ $nom }}</h1>
            <div class="mt-6">
                @include('livewire.carrieres.partials.tuiles', ['tuiles' => [
                    ['Équipes', $totaux['equipes']], ['Matchs (G-N-P)', $totaux['joues'].' ('.$totaux['gagnes'].'-'.$totaux['nuls'].'-'.$totaux['perdus'].')'],
                    ['Victoires', $totaux['pct_victoires'] !== null ? $totaux['pct_victoires'].' %' : '—'], ['Titres', $totaux['titres']],
                ]])
            </div>
        </div>
    </header>
    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        <section class="ms-carte p-5" aria-labelledby="t-bilan">
            <h2 id="t-bilan" class="ms-titre text-2xl">Équipes {{ $role === 'president' ? 'présidées' : 'entraînées' }}</h2>
            <div class="mt-3">@include('livewire.carrieres.partials.bilan', ['bilan' => $bilan, 'avecEquipe' => true])</div>
        </section>
    </div>
</div>
