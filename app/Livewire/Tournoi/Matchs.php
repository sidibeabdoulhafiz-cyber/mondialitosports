<?php

namespace App\Livewire\Tournoi;

use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class Matchs extends Component
{
    public ?int $tournoiId = null;

    /** a_venir | resultats · onglet affiché, dans l'URL pour pouvoir partager la vue */
    #[Url(as: 'vue', except: '')]
    public string $vue = '';

    /** Phase ou poule choisie : « p12 » (phase) ou « g7 » (poule de groupe) */
    #[Url(as: 'groupe', except: '')]
    public string $groupe = '';

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoiId = $tournoi->id;
        if (! in_array($this->vue, ['', 'a_venir', 'resultats'], true)) {
            $this->vue = '';
        }
    }

    public function voir(string $vue): void
    {
        $this->vue = in_array($vue, ['a_venir', 'resultats'], true) ? $vue : '';
    }

    public function choisirGroupe(string $groupe = ''): void
    {
        $this->groupe = preg_match('/^[pg]\d+$/', $groupe) ? $groupe : '';
    }

    public function toutAfficher(): void
    {
        $this->groupe = '';
    }

    public function render()
    {
        $phases = Phase::where('tournoi_id', $this->tournoiId)
            ->with(['poules' => fn ($q) => $q->orderBy('nom')])
            ->orderBy('ordre')
            ->get()
            ->reject(fn ($p) => (bool) ($p->regles['brouillon'] ?? false))
            ->values();

        $type = $this->groupe[0] ?? null;
        $id = (int) substr($this->groupe, 1);

        $base = fn () => Fixture::publics()->with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule', 'tournoi:id,slug'])
            ->where('tournoi_id', $this->tournoiId)
            ->when($type === 'p', fn ($q) => $q->where('phase_id', $id))
            ->when($type === 'g', fn ($q) => $q->where('poule_id', $id));

        // Trois parties bien séparées : en direct, à venir (du plus proche au plus lointain), résultats (du plus récent)
        $direct = $base()->where('statut', 'encours')->orderBy('date_planifie')->get();
        $aVenir = $base()->whereIn('statut', ['planifie', 'reporte'])
            ->orderByRaw('date_planifie is null')->orderBy('date_planifie')->orderBy('id')->get()
            ->groupBy(fn ($m) => $m->date_planifie?->toDateString() ?? 'sans-date');
        $resultats = $base()->where('statut', 'termine')
            ->orderByDesc('date_planifie')->orderByDesc('id')->get()
            ->groupBy(fn ($m) => $m->date_planifie?->toDateString() ?? 'sans-date');

        Seo::page('Calendrier et résultats des matchs du tournoi Mondialito : scores, horaires, terrains et matchs à venir.');

        $tournoi = Tournoi::find($this->tournoiId);

        // Onglet par défaut : « À venir » s'il reste des matchs, sinon « Résultats »
        $onglet = $this->vue ?: ($aVenir->isNotEmpty() ? 'a_venir' : 'resultats');

        // Aucun match au calendrier (quel que soit le filtre) : la page montre le schéma complet du tournoi
        $aucunMatch = ! Fixture::publics()->where('tournoi_id', $this->tournoiId)->exists();

        return view('livewire.tournoi.matchs', compact('phases', 'direct', 'aVenir', 'resultats', 'tournoi', 'onglet', 'aucunMatch'))
            ->title('Matchs et résultats | '.$tournoi->nom)->layoutData(['tournoi' => $tournoi]);
    }
}
