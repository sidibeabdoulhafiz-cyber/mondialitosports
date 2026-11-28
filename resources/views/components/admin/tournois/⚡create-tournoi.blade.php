<?php
use Livewire\Component;
use App\Models\TypeTournoi;
use App\Models\Ville;
use App\Models\Tournoi;
use Illuminate\Support\Str;
use Livewire\WithFileUploads;
use Livewire\TemporaryUploadedFile;
use Livewire\Attributes\On;
use App\Services\TypeCroisementService;
use App\Services\TournoiService;


new class extends Component {
    use WithFileUploads;

    // PROPRIÉTÉS (liées aux inputs)
    public $tournoiId;
    public $nom;
    public $description;
    public bool $est_mondialito = true;
    public $organisateur;
    public $parrain;
    public $type_tournoi_id;
    public $ville_id;
    public $date_debut;
    public $date_fin;
    public $max_equipe = 16;
    public $max_equipe_poule = 4;
    public $frais_inscription = 0;
    public $licence_gratuit = 10;
    public $logo;
    public $oldLogoPath;
    public $statut;
    public $isEdit = null;
    public $etape;
    

    //parametre du tournoi
    public bool $showParams = false;
    public int $nb_qualifies_par_poule = 3;
    public string $choix_derniere_equipe = '';

    // DONNÉES POUR LES SELECTS
    public $typesTournoi = [];
    public $villes = [];

    //Sevices
    protected TournoiService $tournoiService;
    // INITIALISATION
    public function mount()
    {
        $this->tournoiService=(new TournoiService);
        $this->typesTournoi = TypeTournoi::all();
        $this->villes = Ville::orderBy('nom')->get();
    }

    public function resetFields()
    {
        // Dans resetFields()
        $this->etape = 1;
        $this->reset(['tournoiId', 'nom', 'description', 'organisateur', 'parrain', 'type_tournoi_id', 'ville_id', 'date_debut', 'date_fin', 'max_equipe', 'frais_inscription', 'licence_gratuit', 'logo', 'statut', 'isEdit']);
    }
    //  MÉTHODE SAVE

    public function save()
    {
        $this->validate([
            'nom' => 'required|string|max:255',
            'description' => 'required|string|max:300',
            'organisateur' => $this->est_mondialito ? 'nullable|string|max:120' : 'required|string|max:120',
            'parrain' => 'nullable|string|max:120',
            'type_tournoi_id' => 'required',
            'ville_id' => 'required',
            'date_debut' => 'required|date',
            'date_fin' => 'required|date|after:date_debut',
            'choix_derniere_equipe' => 'required',
        ]);

        if ($this->isEdit) {
            $tournoi = Tournoi::findOrFail($this->tournoiId);
            // Vérifier si un nouveau fichier est uploadé
            if ($this->logo instanceof \Illuminate\Http\UploadedFile) {
                if ($tournoi->logo) {
                    Storage::disk('public')->delete($tournoi->logo);
                }
                $logoPath = $this->logo->store('logos/tournois', 'public');
                $tournoi->logo = $logoPath;
            } else {
                // si pas de nouveau fichier, garder l’ancien
                $tournoi->logo = $this->oldLogoPath;
            }
            $tournoi->update([
                'logo' => $tournoi->logo, // ✅ indispensable
                'nom' => $this->nom,
                'slug' => Str::slug($this->nom),
                'description' => $this->description,
                'est_mondialito' => $this->est_mondialito,
                'organisateur' => $this->est_mondialito ? null : $this->organisateur,
                'parrain' => $this->parrain,
                'type_tournoi_id' => $this->type_tournoi_id,
                'ville_id' => $this->ville_id,
                'date_debut' => $this->date_debut,
                'date_fin' => $this->date_fin,
                'max_equipe' => $this->max_equipe,
                'max_equipe_poule' => $this->max_equipe_poule,
                'nbr_equipe_qualifie_poule' => $this->nb_qualifies_par_poule,
                'choix_derniere_equipe' => $this->choix_derniere_equipe,
                'montant_inscription' => $this->frais_inscription,
                'licences_gratuites' => $this->licence_gratuit,
                'statut' => $this->statut,
            ]);
Flux::toast(
            heading: 'success',
            text: 'Tournoi mis à jour avec succès !',
            variant: 'success'
        );
            Flux::modal('modal-tournoi')->close();
            $this->resetFields();
            $this->resetFields();
        } else {
            $logoPath = $this->logo ? $this->logo->store('logos/tournois', 'public') : null;
            Tournoi::create([
                'nom' => $this->nom,
                'slug' => Str::slug($this->nom),
                'description' => $this->description,
                'est_mondialito' => $this->est_mondialito,
                'organisateur' => $this->est_mondialito ? null : $this->organisateur,
                'parrain' => $this->parrain,
                'type_tournoi_id' => $this->type_tournoi_id,
                'ville_id' => $this->ville_id,
                'date_debut' => $this->date_debut,
                'date_fin' => $this->date_fin,
                'max_equipe' => $this->max_equipe,
                'max_equipe_poule' => $this->max_equipe_poule,
                'nbr_equipe_qualifie_poule' => $this->nb_qualifies_par_poule,
                'choix_derniere_equipe' => $this->choix_derniere_equipe,
                'montant_inscription' => $this->frais_inscription,
                'licences_gratuites' => $this->licence_gratuit,
                'logo' => $logoPath,
                'statut' => 'brouillon',
            ]);
            Flux::toast(
            heading: 'success',
            text: 'Tournoi créé avec succès !',
            variant: 'success'
        );
            Flux::modal('modal-tournoi')->close();
            $this->resetFields();
        }
        $this->dispatch('tournoi-cree-ou-modifier');
    }

    #[On('open-modal')]
    public function ouvrirModal()
    {
        // Dans ouvrirModal()
        $this->etape = 1;
        $this->resetFields();
        Flux::modal('modal-tournoi')->show();
        $this->isEdit = false;
    }

    #[On('ouvrir-modal-edit')]
    public function ouvrirModalEdit($id)
    {
        Flux::modal('modal-tournoi')->show();
        $tournoi = Tournoi::findOrFail($id);
        $this->isEdit = true;

        $this->tournoiId = $id;
        $this->nom = $tournoi->nom;
        $this->description = $tournoi->description;
        $this->est_mondialito = (bool) $tournoi->est_mondialito;
        $this->organisateur = $tournoi->organisateur;
        $this->parrain = $tournoi->parrain;
        $this->type_tournoi_id = $tournoi->type_tournoi_id;
        $this->ville_id = $tournoi->ville_id;
        $this->date_debut = $tournoi->date_debut?->format('Y-m-d');
        $this->date_fin = $tournoi->date_fin?->format('Y-m-d');
        $this->max_equipe = $tournoi->max_equipe;
        $this->max_equipe_poule = $tournoi->max_equipe_poule;
        $this->nbr_equipe_qualifie_poule = $tournoi->nb_qualifies_par_poule;
        $this->choix_derniere_equipe = $tournoi->choix_derniere_equipe->value ?? '-';
        $this->frais_inscription = $tournoi->montant_inscription;
        $this->licence_gratuit = $tournoi->licences_gratuites;
        $this->oldLogoPath = $tournoi->logo;
        $this->statut = $tournoi->statut;
    }
};

?>

<div>
    <flux:modal name="modal-tournoi" class="md:w-[650px]">
        <div class="p-0 overflow-hidden rounded-2xl">

            {{-- BARRE DE PROGRESSION --}}
            <div class="flex" style="background-color: #000A67;">
                <button wire:click="$set('etape', 1)" class="flex-1 py-4 text-center transition-all"
                    style="{{ $etape === 1 ? 'background-color: #FEF503; color: #000A67;' : 'color: rgba(255,255,255,0.6);' }}">
                    <span class="text-xs font-black uppercase tracking-widest">1 — Infos</span>
                </button>
                <button wire:click="$set('etape', 2)" class="flex-1 py-4 text-center transition-all"
                    style="{{ $etape === 2 ? 'background-color: #FEF503; color: #000A67;' : 'color: rgba(255,255,255,0.6);' }}">
                    <span class="text-xs font-black uppercase tracking-widest">2 — Dates & Lieux</span>
                </button>
                <button wire:click="$set('etape', 3)" class="flex-1 py-4 text-center transition-all"
                    style="{{ $etape === 3 ? 'background-color: #FEF503; color: #000A67;' : 'color: rgba(255,255,255,0.6);' }}">
                    <span class="text-xs font-black uppercase tracking-widest">3 — Phases</span>
                </button>
            </div>

            <div class="p-6 space-y-5">

                {{-- ÉTAPE 1 — INFORMATIONS GÉNÉRALES --}}
                @if ($etape === 1)
                    <div>
                        <p class="font-black text-lg" style="color: #000A67;">Informations générales</p>
                        <p class="text-sm text-zinc-400">Donnez une identité à votre tournoi</p>
                    </div>

                    <flux:input label="Nom du tournoi" wire:model="nom" placeholder="ex: Mondialito 9e Édition 2026" />

                    <flux:textarea label="Description" wire:model="description"
                        placeholder="Décrivez le tournoi en quelques mots..." rows="3" />

                    <flux:checkbox wire:model.live="est_mondialito" label="Tournoi organisé par Mondialito Sports" />
                    <div class="grid grid-cols-2 gap-4">
                        @unless ($est_mondialito)
                            <flux:input label="Organisateur (propriétaire du tournoi)" wire:model="organisateur" placeholder="ex : KOG" />
                        @endunless
                        <flux:input label="Parrain (facultatif)" wire:model="parrain" placeholder="ex : M. le Maire de Toumodi" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:select label="Type de tournoi" wire:model="type_tournoi_id">
                            <option value="">-- Choisir --</option>
                            @foreach ($typesTournoi as $type)
                                <option value="{{ $type->id }}">{{ $type->nom }}</option>
                            @endforeach
                        </flux:select>

                        <flux:select label="Ville" wire:model="ville_id">
                            <option value="">-- Choisir --</option>
                            @foreach ($villes as $ville)
                                <option value="{{ $ville->id }}">{{ $ville->nom }}</option>
                            @endforeach
                        </flux:select>
                    </div>

                    <div class="flex items-center gap-3">
                        @if ($oldLogoPath && !($logo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile))
                            <img src="{{ asset('storage/' . $oldLogoPath) }}"
                                class="w-16 h-16 rounded-xl object-cover border-2" style="border-color: #000A67;">
                        @elseif($logo instanceof \Livewire\Features\SupportFileUploads\TemporaryUploadedFile)
                            <img src="{{ $logo->temporaryUrl() }}" class="w-16 h-16 rounded-xl object-cover border-2"
                                style="border-color: #FEF503;">
                        @else
                            <div
                                class="w-16 h-16 rounded-xl flex items-center justify-center border-2 border-dashed border-zinc-300">
                                <flux:icon name="photo" class="w-6 h-6 text-zinc-400" />
                            </div>
                        @endif
                        <div class="flex-1">
                            <flux:input type="file" label="Logo du tournoi" wire:model="logo" accept="image/*" />
                        </div>
                    </div>
                @endif

                {{-- ÉTAPE 2 — DATES, ÉQUIPES & FINANCES --}}
                @if ($etape === 2)
                    <div>
                        <p class="font-black text-lg" style="color: #000A67;">Dates, équipes & finances</p>
                        <p class="text-sm text-zinc-400">Planifiez le calendrier et les paramètres d'inscription</p>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:input type="date" label="Date de début" wire:model="date_debut" />
                        <flux:input type="date" label="Date de fin" wire:model="date_fin" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:input type="number" label="Nombre max d'équipes" wire:model="max_equipe"
                            placeholder="ex: 16" min="2" />
                        <flux:input type="number" label="Équipes par poule" wire:model="max_equipe_poule"
                            placeholder="ex: 4" min="2" />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <flux:input type="number" label="Frais d'inscription (FCFA)" wire:model="frais_inscription"
                            placeholder="ex: 50000" min="0" />
                        <flux:input type="number" label="Licences gratuites / équipe" wire:model="licence_gratuit"
                            placeholder="ex: 10" min="0" />
                    </div>

                    {{-- Résumé financier --}}
                    @if ($frais_inscription > 0 && $max_equipe > 0)
                        <div class="rounded-xl p-4 border-l-4 text-sm space-y-1"
                            style="border-color: #FEF503; background-color: rgba(254,245,3,0.08);">
                            <p class="font-semibold" style="color: #000A67;">Estimation financière</p>
                            <p class="text-zinc-500">
                                {{ number_format($frais_inscription * $max_equipe, 0, ',', ' ') }} FCFA
                                si toutes les équipes s'inscrivent
                            </p>
                        </div>
                    @endif
                @endif

                {{-- ÉTAPE 3 — PHASES FINALES --}}
                @if ($etape === 3)
                    <div>
                        <p class="font-black text-lg" style="color: #000A67;">Configuration des phases finales</p>
                        <p class="text-sm text-zinc-400">Définissez comment se dérouleront les éliminatoires</p>
                    </div>

                    <flux:input type="number" wire:model.live="nb_qualifies_par_poule" label="Qualifiés par poule"
                        min="1" max="4" />

                    <flux:select wire:model.live="choix_derniere_equipe" label="Méthode pour le dernier qualifié">
                        <option value="">-- Choisir --</option>
                        <option value="best4e">Meilleur 4e (comparaison des stats)</option>
                        <option value="tirage">Tirage au sort</option>
                    </flux:select>

                    {{-- Résumé des phases --}}
                    @if ($nb_qualifies_par_poule > 0)
                        @php
                            $totalQualifies = $nb_qualifies_par_poule * 5; // 5 poules
                            $phase = match (true) {
                                $totalQualifies <= 4 => 'Demi-finales',
                                $totalQualifies <= 8 => 'Quarts de finale',
                                $totalQualifies <= 16 => 'Huitièmes de finale',
                                default => 'Phase de groupes uniquement',
                            };
                        @endphp
                        <div class="rounded-xl p-4 space-y-3" style="background-color: #000A67;">
                            <p class="font-black text-sm" style="color: #FEF503;">Récapitulatif</p>
                            <div class="grid grid-cols-2 gap-2 text-sm">
                                <div>
                                    <p class="text-zinc-400 text-xs">Total qualifiés</p>
                                    <p class="font-bold text-white">{{ $totalQualifies }} équipes</p>
                                </div>
                                <div>
                                    <p class="text-zinc-400 text-xs">Phase de départ</p>
                                    <p class="font-bold text-white">{{ $phase }}</p>
                                </div>
                                <div>
                                    <p class="text-zinc-400 text-xs">Dernier qualifié (1)</p>
                                    <p class="font-bold text-white">
                                        {{ $choix_derniere_equipe === 'best4e' ? 'Meilleur 4e' : ($choix_derniere_equipe === 'tirage' ? 'Tirage au sort' : 'Non défini') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Statut (en mode édition seulement) --}}
                    @if ($isEdit)
                        <flux:select label="Statut du tournoi" wire:model="statut">
                            <option value="brouillon">Brouillon</option>
                            <option value="ouvert">Ouvert aux inscriptions</option>
                            <option value="en_cours">En cours</option>
                            <option value="termine">Terminé</option>
                            <option value="annule">Annulé</option>
                        </flux:select>
                    @endif
                @endif

                {{-- ERREURS --}}
                @if ($errors->any())
                    <div class="rounded-lg p-3 bg-red-50 dark:bg-red-500/10 border border-red-200">
                        <ul class="text-sm text-red-600 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>• {{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{-- NAVIGATION --}}
                <div class="flex gap-3 pt-2">
                    @if ($etape > 1)
                        <flux:button variant="ghost" class="flex-1" wire:click="$set('etape', {{ $etape - 1 }})">
                            ← Précédent
                        </flux:button>
                    @else
                        <flux:button variant="ghost" class="flex-1"
                            x-on:click="$flux.modal('modal-tournoi').close()">
                            Annuler
                        </flux:button>
                    @endif

                    @if ($etape < 3)
                        <flux:button class="flex-1" wire:click="$set('etape', {{ $etape + 1 }})"
                            style="background-color: #000A67; color: white;">
                            Suivant →
                        </flux:button>
                    @else
                        <flux:button class="flex-1" wire:click="save" wire:loading.attr="disabled"
                            style="background-color: #000A67; color: white;">
                            <span wire:loading.remove wire:target="save">
                                {{ $isEdit ? '✅ Mettre à jour' : '🚀 Créer le tournoi' }}
                            </span>
                            <span wire:loading wire:target="save">
                                Enregistrement...
                            </span>
                        </flux:button>
                    @endif
                </div>

            </div>
        </div>
    </flux:modal>
</div>
