{{-- Bien démarrer : juste après l'inscription, on guide la personne selon ce qu'elle veut faire. --}}
<div class="ms-page">
    <div class="mx-auto max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <p class="text-sm font-bold uppercase tracking-wide text-ms-bleu">Bien démarrer</p>
        <h1 class="ms-titre mt-1 text-3xl sm:text-4xl">Bienvenue {{ $prenom }} ! Que voulez-vous faire ?</h1>
        <p class="mt-2 text-ms-gris">Choisissez, et on vous montre l’essentiel en quelques étapes.</p>

        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach (['spectateur' => ['Suivre les matchs, acheter des billets, voter', 'Je suis supporter'], 'president' => ['Inscrire et gérer mon équipe', 'Je suis président d’équipe']] as $cle => [$texte, $titre])
                <button type="button" wire:click="choisir('{{ $cle }}')" aria-pressed="{{ $profil === $cle ? 'true' : 'false' }}"
                    class="ms-focus rounded-3xl p-5 text-left ring-2 transition {{ $profil === $cle ? 'bg-ms-navy text-white ring-ms-navy' : 'bg-white ring-ms-ligne hover:ring-ms-bleu' }}">
                    <span class="block text-lg font-bold">{{ $titre }}</span>
                    <span class="mt-1 block text-sm {{ $profil === $cle ? 'text-white/80' : 'text-ms-gris' }}">{{ $texte }}</span>
                </button>
            @endforeach
        </div>

        @foreach ($chapitres as $c)
            <section class="mt-6 rounded-3xl bg-white p-5 ring-1 ring-ms-ligne sm:p-6" wire:key="bd-{{ $c['id'] }}">
                <h2 class="ms-titre text-2xl">{{ $c['titre'] }}</h2>
                <ol class="mt-4 space-y-3">
                    @foreach ($c['etapes'] as $k => [$titre, $detail])
                        <li class="flex gap-3">
                            <span class="grid size-8 shrink-0 place-items-center rounded-full bg-ms-jaune text-sm font-bold text-ms-navy">{{ $k + 1 }}</span>
                            <div><p class="font-bold">{{ $titre }}</p><p class="text-sm text-ms-gris">{{ $detail }}</p></div>
                        </li>
                    @endforeach
                </ol>
                @if (isset($actions[$c['id']]))
                    <a href="{{ $actions[$c['id']][0] }}" wire:navigate class="ms-focus mt-5 inline-flex min-h-11 items-center rounded-full bg-ms-navy px-5 text-sm font-bold text-white hover:bg-ms-bleu">{{ $actions[$c['id']][1] }} →</a>
                @endif
            </section>
        @endforeach

        <div class="mt-8 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('guide') }}{{ $profil ? '?pour='.$profil : '' }}" wire:navigate class="ms-lien">Lire tout le guide</a>
            <div class="grid gap-2 sm:flex">
                <a href="{{ route('guide.pdf') }}" class="ms-focus inline-flex min-h-11 items-center justify-center rounded-full bg-white px-5 text-sm font-semibold text-ms-navy ring-1 ring-ms-ligne">Télécharger le guide (PDF)</a>
                <a href="{{ route('compte') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center justify-center rounded-full bg-ms-jaune px-5 text-sm font-bold text-ms-navy">Aller dans Mon espace</a>
            </div>
        </div>
    </div>
</div>
