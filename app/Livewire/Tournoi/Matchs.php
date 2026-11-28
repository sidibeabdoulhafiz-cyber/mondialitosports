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
#[Title('Matchs et résultats — Tournoi Mondialito')]
class Matchs extends Component
{
    public ?int $tournoiId = null;

    /** tous | a_venir | termine — dans l'URL pour pouvoir partager une vue filtrée */
    #[Url(except: 'tous')]
    public string $filtre = 'tous';

    /** Phase ou poule choisie : « p12 » (phase) ou « g7 » (poule de groupe) */
    #[Url(as: 'groupe', except: '')]
    public string $groupe = '';

    public function mount(): void
    {
        $this->tournoiId = Tournoi::whereIn('statut', ['en_cours', 'ouvert', 'termine'])
            ->orderByRaw("case statut when 'en_cours' then 0 when 'ouvert' then 1 else 2 end")
            ->latest('date_debut')
            ->value('id');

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

        $matchs = Fixture::with(['equipeDomicile', 'equipeExterieur', 'phase', 'poule'])
            ->where('tournoi_id', $this->tournoiId)
            ->when($type === 'p', fn ($q) => $q->where('phase_id', $id))
            ->when($type === 'g', fn ($q) => $q->where('poule_id', $id))
            ->when($this->filtre === 'a_venir', fn ($q) => $q->whereIn('statut', ['planifie', 'encours', 'reporte']))
            ->when($this->filtre === 'termine', fn ($q) => $q->where('statut', 'termine'))
            ->orderByRaw('date_planifie is null')
            ->orderBy('date_planifie', $this->filtre === 'termine' ? 'desc' : 'asc')
            ->orderBy('id')
            ->get();

        // Regroupement par jour : « Samedi 14 décembre »
        $parJour = $matchs->groupBy(fn ($m) => $m->date_planifie?->toDateString() ?? 'sans-date');

        Seo::page('Calendrier et résultats des matchs du tournoi Mondialito : scores, horaires, terrains et matchs à venir.');

        return view('livewire.tournoi.matchs', compact('phases', 'parJour'));
    }
}
