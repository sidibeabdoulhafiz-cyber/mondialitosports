<div class="max-w-2xl">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route(auth()->user()->peutGererEquipe() ? 'compte.equipes' : 'compte') }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full bg-white px-4 text-sm font-semibold ring-1 ring-ms-ligne hover:bg-ms-fond">
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg>
            {{ auth()->user()->peutGererEquipe() ? 'Mes équipes' : 'Mon espace' }}
        </a>
        <a href="{{ route('tournois.show', $tournoi) }}" wire:navigate class="ms-focus inline-flex min-h-11 items-center gap-1.5 rounded-full px-3 text-sm font-semibold text-ms-bleu hover:bg-white">
            Page du tournoi
            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg>
        </a>
    </div>
    <x-espace.entete titre="Inscrire une équipe" :sous-titre="$tournoi->nom" />

    @if ($monEquipe && auth()->user()->peutGererEquipe())
        @php $p = $monEquipe->paiements->sortByDesc('id')->first(); @endphp
        <div class="ms-carte mt-6 p-6">
            <div class="flex items-center gap-4">
                <x-ms.equipe-logo :equipe="$monEquipe" taille="lg" />
                <div>
                    <p class="text-lg font-bold">{{ $monEquipe->nom }}</p>
                    <p class="text-sm text-ms-gris">{{ $monEquipe->statut_label }}</p>
                </div>
            </div>
            @if ($p && $p->statut->value !== 'valide')
                <a href="{{ route('paiements.suivi', $p) }}" wire:navigate class="ms-focus mt-5 inline-flex rounded-full bg-ms-bleu px-5 py-2.5 font-semibold text-white hover:bg-ms-navy">
                    {{ $p->peutRecevoirJustificatif() ? 'Payer l’inscription ('.$p->montantFormate().')' : 'Suivre mon paiement' }}
                </a>
            @else
                <a href="{{ route('compte.effectif', $monEquipe) }}" wire:navigate class="ms-focus mt-5 inline-flex rounded-full bg-ms-navy px-5 py-2.5 font-semibold text-white hover:bg-ms-bleu">Gérer mes joueurs</a>
            @endif
        </div>
    @elseif (! auth()->user()->peutGererEquipe())
        <div class="ms-carte mt-6 p-6">
            <p class="text-lg font-bold">Réservé aux présidents d’équipe</p>
            @if (auth()->user()->demandePresidenceEnCours())
                <p class="mt-2 text-ms-gris">Votre demande est en cours d’examen : Mondialito Sports vous confirmera dès qu’elle est acceptée. Vous pourrez alors inscrire votre équipe.</p>
            @else
                <p class="mt-2 text-ms-gris">Seul le président d’une équipe peut l’inscrire. Faites la demande depuis votre espace : l’organisation la valide, puis vous pourrez inscrire votre équipe.</p>
            @endif
            <a href="{{ route('compte') }}" wire:navigate class="ms-focus mt-5 inline-flex rounded-full bg-ms-bleu px-5 py-2.5 font-semibold text-white hover:bg-ms-navy">
                {{ auth()->user()->demandePresidenceEnCours() ? 'Voir ma demande' : 'Devenir président d’équipe' }}
            </a>
        </div>
    @elseif ($tournoi->statut?->value !== 'ouvert')
        <div class="ms-carte mt-6 px-6 py-10 text-center text-ms-gris">Les inscriptions ne sont pas ouvertes pour ce tournoi.</div>
    @elseif ($places === 0)
        <div class="ms-carte mt-6 px-6 py-10 text-center text-ms-gris">Le tournoi est complet. Écrivez-nous pour être sur liste d’attente.</div>
    @else
        <div class="mt-4 grid grid-cols-2 gap-3 text-center">
            <div class="ms-carte py-3"><p class="text-xs text-ms-gris">Frais d’inscription</p><p class="ms-score text-2xl">{{ $montant > 0 ? number_format($montant, 0, ',', ' ').' F' : 'Gratuit' }}</p></div>
            <div class="ms-carte py-3"><p class="text-xs text-ms-gris">Places restantes</p><p class="ms-score text-2xl">{{ $places }}</p></div>
        </div>

        <form wire:submit="inscrire" class="ms-carte mt-6 space-y-5 p-5 sm:p-6">
            @if ($clubs->isNotEmpty())
                <label class="block">
                    <span class="text-sm font-semibold">Cette équipe a déjà participé à un tournoi ?</span>
                    <select wire:model="club_id" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3">
                        <option value="">Non, c’est une nouvelle équipe</option>
                        @foreach ($clubs as $c)<option value="{{ $c->id }}">Oui : {{ $c->nom }}</option>@endforeach
                    </select>
                    <span class="mt-1 block text-xs text-ms-gris">Son bilan des tournois précédents la suivra, même si vous changez son nom.</span>
                    @error('club_id')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
            @endif
            <label class="block">
                <span class="text-sm font-semibold">Nom de l’équipe</span>
                <input type="text" wire:model="nom" maxlength="60" required class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3" placeholder="Ex. : Lions de Kokumbo">
                @error('nom')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <label class="block">
                    <span class="text-sm font-semibold">Ville ou quartier</span>
                    <select wire:model="ville_id" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3">
                        <option value="">-</option>
                        @foreach ($villes as $id => $nomVille)<option value="{{ $id }}">{{ $nomVille }}</option>@endforeach
                    </select>
                </label>
                <label class="block">
                    <span class="text-sm font-semibold">Téléphone du président</span>
                    <input type="tel" wire:model="telephone" inputmode="tel" autocomplete="tel" class="ms-focus mt-1 w-full rounded-xl border border-ms-ligne bg-white px-4 py-3" placeholder="07 00 00 00 00">
                    @error('telephone')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
            <label class="block">
                <span class="text-sm font-semibold">Logo (facultatif)</span>
                <input type="file" wire:model="logo" accept=".jpg,.jpeg,.png,.webp,.gif,.avif,.bmp" class="mt-1 block w-full text-sm file:mr-3 file:rounded-full file:border-0 file:bg-ms-ciel file:px-4 file:py-2 file:font-semibold file:text-ms-navy">
                <p class="mt-1 text-xs text-ms-gris">JPG, PNG, WebP, GIF, AVIF ou BMP, 3 Mo au plus.</p>
                @error('logo')<span class="mt-1 block text-sm text-red-600">{{ $message }}</span>@enderror
            </label>
            @if ($tournoi->reglement_pdf)
                <a href="{{ asset('storage/'.$tournoi->reglement_pdf) }}" download="Reglement-{{ \Illuminate\Support\Str::slug($tournoi->nom) }}.pdf" target="_blank" rel="noopener"
                    class="ms-focus flex items-center gap-4 rounded-2xl bg-ms-fond p-4 ring-1 ring-ms-ligne hover:ring-ms-bleu/40">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-white font-bold text-ms-direct ring-1 ring-ms-ligne">PDF</span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">Règlement du tournoi</span>
                        <span class="block text-xs text-ms-gris">À lire avant d’inscrire votre équipe</span>
                    </span>
                    <span class="shrink-0 text-sm font-semibold text-ms-bleu">Télécharger</span>
                </a>
            @endif
            <label class="flex items-start gap-3 text-sm">
                <input type="checkbox" wire:model="reglement" class="mt-0.5 size-5 shrink-0 rounded border-ms-ligne text-ms-bleu">
                <span>J’ai lu et j’accepte le règlement du tournoi, et je confirme être le responsable de l’équipe.</span>
            </label>
            @error('reglement')<span class="block text-sm text-red-600">{{ $message }}</span>@enderror

            <button type="submit" class="ms-focus w-full rounded-full bg-ms-bleu px-6 py-3.5 font-bold text-white hover:bg-ms-navy disabled:opacity-60" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="inscrire">{{ $montant > 0 ? 'Continuer vers le paiement' : 'Envoyer l’inscription' }}</span>
                <span wire:loading wire:target="inscrire">Envoi…</span>
            </button>
            @if ($montant > 0)
                <p class="text-center text-xs text-ms-gris">Paiement par Wave à l’étape suivante. L’inscription est confirmée après vérification du paiement.</p>
            @endif
        </form>
    @endif
</div>
