<div class="ms-page">
    <header class="bg-ms-navy text-white">
        <div class="mx-auto max-w-3xl px-4 py-10 sm:px-6">
            <h1 class="ms-titre text-4xl uppercase sm:text-6xl">Alertes</h1>
            <p class="mt-3 text-white/80">Coups d’envoi, buts, scores et annonces. Pour les recevoir même quand le site est fermé, activez les alertes sur cet appareil.</p>
            <div class="mt-4"><x-ms.alertes ton="sombre" /></div>
        </div>
    </header>
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6">
        <ul class="space-y-3">
            @forelse ($alertes as $a)
                <li wire:key="al-{{ $a->id }}">
                    <a href="{{ $a->url ?: url('/') }}" class="ms-carte ms-focus block p-4 hover:ring-2 hover:ring-ms-bleu">
                        <span class="flex items-baseline justify-between gap-3">
                            <span class="font-bold">{{ $a->titre }}</span>
                            <time datetime="{{ $a->envoyee_at->toIso8601String() }}" class="shrink-0 text-xs text-ms-gris">{{ $a->envoyee_at->diffForHumans() }}</time>
                        </span>
                        @if ($a->corps)<span class="mt-1 block text-sm text-ms-gris">{{ $a->corps }}</span>@endif
                        @if ($a->cible === 'utilisateur')<span class="mt-2 inline-block rounded-full bg-ms-jaune px-2 py-0.5 text-xs font-bold text-ms-navy">Pour vous</span>@endif
                    </a>
                </li>
            @empty
                <li class="ms-carte p-8 text-center text-ms-gris">Aucune alerte pour le moment.</li>
            @endforelse
        </ul>
        <div class="mt-6">{{ $alertes->links() }}</div>
    </div>
</div>
