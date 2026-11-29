<div class="space-y-6 text-center">
    <span class="mx-auto grid size-16 place-items-center rounded-full bg-ms-ciel text-ms-bleu" aria-hidden="true">
        <svg class="size-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
    </span>
    <div>
        <h1 class="ms-titre text-3xl text-ms-navy">Dernière étape</h1>
        @if ($connecte)
            <p class="mt-2 text-ms-gris">Nous avons envoyé un code à 6 chiffres à <strong class="text-ms-navy">{{ $email }}</strong>. Saisissez-le pour terminer votre inscription.</p>
        @else
            <p class="mt-2 text-ms-gris">Saisissez l’adresse e-mail de votre inscription et le code à 6 chiffres reçu.</p>
        @endif
    </div>

    @if (session('status'))
        <p class="rounded-2xl bg-green-50 px-4 py-3 text-sm font-medium text-green-800 ring-1 ring-green-200" role="status">{{ session('status') }}</p>
    @endif

    <form wire:submit="valider" class="space-y-4 text-left">
        @unless ($connecte)
            <label class="block">
                <span class="text-sm font-semibold text-ms-navy">Adresse e-mail</span>
                <input type="email" wire:model="email" required autocomplete="email" inputmode="email" autocapitalize="none" class="ms-focus mt-1 w-full rounded-2xl border border-ms-ligne bg-white px-4 py-3 text-ms-navy">
                @error('email')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>
        @endunless
        <label class="block">
            <span class="text-sm font-semibold text-ms-navy">Code reçu par e-mail</span>
            <input type="text" wire:model="code" required autofocus inputmode="numeric" autocomplete="one-time-code" maxlength="7" pattern="[0-9 ]*"
                placeholder="000000" aria-describedby="aide-code"
                class="ms-focus mt-1 w-full rounded-2xl border border-ms-ligne bg-white px-4 py-4 text-center font-mono text-3xl font-bold tracking-[.4em] text-ms-navy placeholder:text-ms-ligne">
            <span id="aide-code" class="mt-1 block text-xs text-ms-gris">Valable 30 minutes. Pensez à regarder dans les courriers indésirables.</span>
            @error('code')<span class="mt-1 block text-sm font-medium text-red-600" role="alert">{{ $message }}</span>@enderror
        </label>
        <button type="submit" wire:loading.attr="disabled" class="ms-focus flex min-h-12 w-full items-center justify-center rounded-full bg-ms-navy px-6 font-bold text-white hover:bg-ms-bleu disabled:opacity-60">
            <span wire:loading.remove wire:target="valider">Valider et terminer</span>
            <span wire:loading wire:target="valider">Vérification…</span>
        </button>
    </form>

    <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-sm">
        <button type="button" wire:click="renvoyer" class="ms-focus font-semibold text-ms-bleu hover:underline">Renvoyer un code</button>
        @if ($connecte)
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="ms-focus font-semibold text-ms-gris hover:text-ms-navy" data-test="logout-button">Se déconnecter</button>
            </form>
        @else
            <a href="{{ route('login', array_filter(['email' => $email])) }}" class="ms-focus font-semibold text-ms-gris hover:text-ms-navy">Se connecter</a>
        @endif
    </div>
</div>
