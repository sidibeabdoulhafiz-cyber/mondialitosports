<x-layouts::auth title="Confirmer votre adresse">
    <div class="space-y-6 text-center">
        <span class="mx-auto grid size-16 place-items-center rounded-full bg-ms-ciel text-ms-bleu" aria-hidden="true">
            <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
        </span>
        <div>
            <h1 class="ms-titre text-3xl text-ms-navy">Confirmez votre adresse</h1>
            <p class="mt-2 text-ms-gris">Nous vous avons envoyé un lien à <strong class="text-ms-navy">{{ auth()->user()?->email }}</strong>. Cliquez dessus pour confirmer votre adresse.</p>
        </div>
        @if (session('status') == 'verification-link-sent')
            <p class="rounded-2xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">Un nouveau lien vient de partir.</p>
        @endif
        <form method="POST" action="{{ route('verification.send') }}" x-data="{ envoi: false }" x-on:submit="envoi = true">
            @csrf
            <x-auth.bouton attente="Envoi…">Renvoyer le lien</x-auth.bouton>
        </form>
        <div class="flex items-center justify-center gap-4 text-sm">
            <a href="{{ route('compte') }}" class="ms-lien">Continuer vers mon espace</a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ms-focus font-semibold text-ms-gris hover:text-ms-navy" data-test="logout-button">Se déconnecter</button>
            </form>
        </div>
    </div>
</x-layouts::auth>
