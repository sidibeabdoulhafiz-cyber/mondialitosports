<x-filament-panels::page>
    @php
        $ok = 'bg-success-50 text-success-700 ring-success-600/20 dark:bg-success-500/10 dark:text-success-400';
        $ko = 'bg-danger-50 text-danger-700 ring-danger-600/20 dark:bg-danger-500/10 dark:text-danger-400';
        $neutre = 'bg-gray-50 text-gray-600 ring-gray-500/20 dark:bg-white/5 dark:text-gray-300';
        $badge = 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1';
        $secours = in_array($etat['principal'], ['failover', 'secours'], true);
    @endphp

    {{-- État --}}
    <x-filament::section icon="heroicon-o-signal" heading="Comment partent les e-mails">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                <p class="text-xs text-gray-500">Mode</p>
                <p class="mt-1 font-semibold">{{ $secours ? 'Secours : '.implode(' → ', array_map(fn ($m) => $libelles[$m], $etat['moyens'])) : $etat['principal'] }}</p>
                @if ($etat['principal'] === 'log')<p class="mt-1 text-xs text-danger-600">MAIL_MAILER=log : les e-mails ne partent pas, ils sont écrits dans un fichier.</p>@endif
            </div>
            <div class="rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                <p class="text-xs text-gray-500">Brevo</p>
                <p class="mt-1"><span class="{{ $badge }} {{ $etat['brevo'] ? $ok : $ko }}">{{ $etat['brevo'] ? 'clé enregistrée' : 'pas de clé' }}</span></p>
            </div>
            <div class="rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                <p class="text-xs text-gray-500">Boîte e-mail (SMTP)</p>
                <p class="mt-1"><span class="{{ $badge }} {{ $etat['smtp'] ? $neutre : $ko }}">{{ $etat['smtp'] ?: 'non configurée' }}</span></p>
            </div>
            <div class="rounded-xl p-3 ring-1 ring-gray-950/5 dark:ring-white/10">
                <p class="text-xs text-gray-500">Expéditeur</p>
                <p class="mt-1 truncate font-semibold" title="{{ $etat['expediteur'] }}">{{ $etat['nom'] }} &lt;{{ $etat['expediteur'] }}&gt;</p>
            </div>
        </div>
        @if ($echecs)
            <p class="mt-4 rounded-xl bg-danger-50 p-3 text-sm text-danger-700 ring-1 ring-danger-600/20 dark:bg-danger-500/10 dark:text-danger-400">
                <strong>{{ $echecs }} e-mail(s) ne sont pas partis</strong> ces 7 derniers jours (codes d’inscription, mots de passe oubliés…). Voir le journal ci-dessous et faites un essai d’envoi.
            </p>
        @endif
        @if (! $etat['brevo'])
            <p class="mt-4 rounded-xl bg-warning-50 p-3 text-sm text-warning-800 ring-1 ring-warning-600/20 dark:bg-warning-500/10 dark:text-warning-300">
                Sans Brevo, les e-mails partent par la boîte LWS ou par le serveur : ils arrivent souvent en indésirables ou se perdent. Ajoutez une clé Brevo ci-dessous.
            </p>
        @endif
    </x-filament::section>

    {{-- Résultat du dernier essai --}}
    @if ($essais)
        <x-filament::section icon="heroicon-o-beaker" heading="Résultat de l’essai">
            <ul class="space-y-2">
                @foreach ($essais as $e)
                    <li class="rounded-xl p-3 ring-1 {{ $e['ok'] ? 'ring-success-600/20' : 'ring-danger-600/20' }}">
                        <p class="flex items-center gap-2 text-sm font-semibold"><span class="{{ $badge }} {{ $e['ok'] ? $ok : $ko }}">{{ $e['ok'] ? 'OK' : 'Échec' }}</span>{{ $e['libelle'] }}</p>
                        @if ($e['erreur'])<p class="mt-1 font-mono text-xs text-gray-500">{{ $e['erreur'] }}</p>@endif
                        @if ($e['conseil'])<p class="mt-1 text-sm"><strong>À faire :</strong> {{ $e['conseil'] }}</p>@endif
                    </li>
                @endforeach
            </ul>
        </x-filament::section>
    @endif

    <form wire:submit="enregistrer" class="space-y-4">
        {{ $this->form }}
        <x-filament::button type="submit" icon="heroicon-m-check">Enregistrer</x-filament::button>
    </form>

    {{-- Journal --}}
    <x-filament::section icon="heroicon-o-queue-list" heading="Derniers e-mails" description="Le moyen qui a porté chaque e-mail, ou pourquoi il n’est pas parti. Tout le journal : Communication → Journal des e-mails.">
        @if ($journal->isEmpty())
            <p class="text-sm text-gray-500">Aucun e-mail envoyé depuis la mise à jour.</p>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="text-xs text-gray-500"><tr><th class="py-2 pe-3">Date</th><th class="pe-3">Destinataire</th><th class="pe-3">Sujet</th><th class="pe-3">Résultat</th></tr></thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                        @foreach ($journal as $j)
                            <tr class="align-top">
                                <td class="whitespace-nowrap py-2 pe-3 text-gray-500">{{ $j->created_at?->format('d/m H:i') }}</td>
                                <td class="pe-3 py-2">{{ $j->destinataire }}</td>
                                <td class="pe-3 py-2">{{ $j->sujet }}</td>
                                <td class="py-2">
                                    @if ($j->statut === 'envoye')
                                        <span class="{{ $badge }} {{ $j->moyen === 'sendmail' || ! $j->moyen ? $neutre : $ok }}">{{ $libelles[$j->moyen] ?? ($j->moyen ?: 'envoyé') }}</span>
                                    @else
                                        <span class="{{ $badge }} {{ $ko }}">{{ $j->statut === 'non_envoye' ? 'écrit dans un fichier (pas envoyé)' : 'non envoyé' }}</span>
                                    @endif
                                    @if ($j->erreur)<p class="mt-1 max-w-xl whitespace-pre-line font-mono text-[11px] text-gray-500">{{ $j->erreur }}</p>@endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-filament::section>
</x-filament-panels::page>
