<?php

namespace App\Livewire\Tournoi;

use App\Models\Tournoi;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.tournoi')]
#[Title('Classements — Tournoi Mondialito')]
class ClassementsPoule extends Component
{
    public ?int $tournoiId = null;

    public function mount(): void
    {
        $defaut = Tournoi::where('statut', 'en_cours')->first()
            ?? Tournoi::whereIn('statut', ['en_cours', 'termine', 'ouvert'])->latest()->first();

        $this->tournoiId = $defaut?->id;
    }

    public function selectionnerTournoi(int $id): void
    {
        $this->tournoiId = $id;
    }

    public function render()
    {
        $tournois = Tournoi::whereIn('statut', ['en_cours', 'termine'])->latest()->get();

        $tournoi = $this->tournoiId
            ? Tournoi::with([
                'phases.poules.classements.equipe',
                'phases.poules.classements' => fn($q) => $q
                    ->orderByDesc('points')
                    ->orderByDesc('difference_but')
                    ->orderByDesc('but_marque'),
              ])->find($this->tournoiId)
            : null;

        \App\Support\Seo::page('Classements des poules du tournoi Mondialito, mis à jour après chaque match : points, buts marqués, différence de buts.');

        return view('livewire.tournoi.classements-poule', compact('tournois', 'tournoi'));
    }
}