<ol class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Étapes du tournoi">
    @foreach ($etapes as $i => $e)
        <li @class([
            'flex flex-col rounded-xl p-4 ring-1',
            'bg-white ring-2 ring-primary-600 dark:bg-gray-900' => $e['etat'] === 'en_cours',
            'bg-white ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10' => $e['etat'] === 'fait',
            'bg-gray-50 ring-gray-950/5 dark:bg-white/5 dark:ring-white/10' => $e['etat'] === 'a_venir',
        ])>
            <div class="flex items-center gap-3">
                <span @class([
                    'grid size-7 shrink-0 place-items-center rounded-full text-xs font-bold',
                    'bg-success-600 text-white' => $e['etat'] === 'fait',
                    'bg-primary-600 text-white' => $e['etat'] === 'en_cours',
                    'bg-gray-200 text-gray-600 dark:bg-white/10 dark:text-gray-300' => $e['etat'] === 'a_venir',
                ])>
                    @if ($e['etat'] === 'fait')
                        <x-filament::icon icon="heroicon-m-check" class="size-4" />
                    @else
                        {{ $i + 1 }}
                    @endif
                </span>
                <p class="font-semibold text-gray-950 dark:text-white">{{ $e['titre'] }}</p>
                @if ($e['etat'] === 'en_cours')
                    <span class="ml-auto text-xs font-semibold text-primary-600 dark:text-primary-400">Étape actuelle</span>
                @endif
            </div>
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">{{ $e['detail'] }}</p>
            @if ($e['url'] && $e['action'])
                <div class="mt-auto pt-3">
                    <x-filament::button tag="a" :href="$e['url']" size="sm" :color="$e['etat'] === 'en_cours' ? 'primary' : 'gray'" :outlined="$e['etat'] !== 'en_cours'">
                        {{ $e['action'] }}
                    </x-filament::button>
                </div>
            @elseif ($e['action'])
                <p class="mt-auto pt-3 text-xs text-gray-500">{{ $e['action'] }}</p>
            @endif
        </li>
    @endforeach
</ol>
