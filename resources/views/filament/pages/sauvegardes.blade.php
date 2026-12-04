<x-filament-panels::page>
    @if ($verification)
        <div @class(['rounded-xl p-4 text-sm font-semibold ring-1', 'bg-success-50 text-success-800 ring-success-600/20' => $verification['ok'], 'bg-danger-50 text-danger-800 ring-danger-600/20' => ! $verification['ok']])>
            {{ $verification['nom'] }} : {{ $verification['message'] }}
        </div>
    @endif
    <x-filament::section heading="Copies disponibles" description="Vérifier relit la sauvegarde et la compare à la base actuelle (toutes les tables doivent y être). Pour restaurer : importer le fichier .sql.gz dans phpMyAdmin (LWS).">
        @forelse ($sauvegardes as $s)
            <div class="flex flex-wrap items-center gap-3 border-b border-gray-100 py-2.5 last:border-0 dark:border-white/5">
                <x-filament::icon :icon="str_ends_with($s['nom'], '.zip') ? 'heroicon-o-photo' : 'heroicon-o-circle-stack'" class="size-5 text-gray-400" />
                <span class="min-w-0 flex-1 truncate font-mono text-sm">{{ $s['nom'] }}</span>
                <span class="text-xs text-gray-500">{{ \Illuminate\Support\Number::fileSize($s['taille'], 1) }} · {{ \Illuminate\Support\Carbon::createFromTimestamp($s['date'])->timezone(config('app.timezone'))->translatedFormat('j M Y H:i') }}</span>
                @if (str_ends_with($s['nom'], '.sql.gz'))
                    <x-filament::button size="xs" color="gray" wire:click="verifier(@js($s['nom']))">Vérifier</x-filament::button>
                @endif
                <x-filament::button size="xs" color="gray" tag="a" :href="route('admin.sauvegarde', $s['nom'])" icon="heroicon-m-arrow-down-tray">Télécharger</x-filament::button>
            </div>
        @empty
            <p class="text-sm text-gray-500">Aucune sauvegarde pour l’instant. La première se fera cette nuit (tâche planifiée), ou maintenant avec « Sauvegarder la base maintenant ».</p>
        @endforelse
    </x-filament::section>
</x-filament-panels::page>
