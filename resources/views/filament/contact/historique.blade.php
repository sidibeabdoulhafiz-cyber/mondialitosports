@php $d = $getRecord(); @endphp
<ol class="space-y-3">
    @foreach ($d->historique()->with('auteur')->get() as $h)
        <li class="rounded-xl p-3 ring-1 {{ $h->type === 'note' ? 'bg-amber-50 ring-amber-200 dark:bg-amber-400/10 dark:ring-amber-400/20' : ($h->type === 'echec' ? 'bg-red-50 ring-red-200 dark:bg-red-400/10' : 'ring-gray-950/5 dark:ring-white/10') }}">
            <div class="flex flex-wrap items-baseline gap-x-3 text-xs text-gray-500">
                <span class="font-semibold text-gray-900 dark:text-white">{{ \App\Models\HistoriqueDemande::LIBELLES[$h->type] ?? $h->type }}</span>
                <span>{{ $h->created_at->format('d/m/Y à H:i') }}</span>
                <span>{{ $h->auteur?->name ?? ($h->type === 'creation' ? 'Formulaire du site' : 'Système') }}</span>
            </div>
            @if ($h->contenu)
                <p class="mt-1 whitespace-pre-line text-sm">{{ $h->contenu }}</p>
            @endif
            @if ($h->piece_jointe)
                <a href="{{ route('admin.contact.piece', $h) }}" class="mt-1 inline-flex text-sm font-semibold text-primary-600 hover:underline">Pièce jointe : {{ $h->piece_jointe_nom }}</a>
            @endif
        </li>
    @endforeach
    @foreach ($d->emails()->get() as $e)
        <li class="text-xs text-gray-500">E-mail « {{ $e->sujet }} » à {{ $e->destinataire }} : {{ $e->statut === 'envoye' ? 'remis au service d’envoi' : 'échec' }} le {{ $e->created_at->format('d/m/Y à H:i') }}@if ($e->erreur) ({{ \Illuminate\Support\Str::limit($e->erreur, 160) }})@endif</li>
    @endforeach
</ol>
