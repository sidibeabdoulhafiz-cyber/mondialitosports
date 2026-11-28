<?php

namespace App\Livewire\Tournoi;

use App\Models\Fixture;
use App\Models\Phase;
use App\Models\Tournoi;
use App\Support\Seo;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('layouts.tournoi')]
class Matchs extends Component
{
    public ?int $tournoiId = null;

    /** tous | a_venir | termine — dans l'URL pour pouvoir partager une vue filtrée */
    #[Url(except: 'tous')]
    public string $filtre = 'tous';

    /** Phase ou poule choisie : « p12 » (phase) ou « g7 » (poule de groupe) */
    #[Url(as: 'groupe', except: '')]
    public string $groupe = '';

    public function mount(Tournoi $tournoi): void
    {
        abort_unless($tournoi->estPublic() || auth()->user()?->estAdmin(), 404);
        $this->tournoiId = $tournoi->id;
        if (! in_array($this->filtre, ['tous', 'a_venir', 'termine'], true)) {
            $this->filtre = 'tous';
        }
    }

    public function filtrer(string $filtre): void
    {
        $this->filtre = in_array($filtre, ['tous', 'a_venir', 'termine'], true) ? $filtre : 'tous';
    }

    public function choisirGroupe(string $groupe = ''): void
    {
        $this->groupe = preg_match('/^[pg]\d+$/', $groupe) ? $groupe : '';
    }

    public function toutAfficher(): void
    {
        $this->filtre = 'tous';
        $this->groupe = '';
    }

    public function render()
    {
        $phases = Phase::where('tournoi_id', $this->tournoiId)
            ->with(['poules' => fn ($q) => $q->orderBy('nom')])
            ->orderBy('ordre')
            ->get();

        $type = $this->groupe[0] ?? null;
        $id = (int) substr($this->groupe, 1);

        $base = fn () => Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule'])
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

        return view('livewire.tournoi.matchs', compact('phases', 'direct', 'aVenir', 'resultats', 'tournoi'))
            ->title('Matchs et résultats — '.$tournoi->nom)->layoutData(['tournoi' => $tournoi]);
    }
}
