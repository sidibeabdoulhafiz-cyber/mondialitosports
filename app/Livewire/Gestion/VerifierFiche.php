<?php

namespace App\Livewire\Gestion;

use App\Models\FicheCochee;
use App\Models\Fixture;
use App\Services\VerificationFiche;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Vérification de la fiche de match cochée : le gestionnaire (ou l'administrateur) prend la photo de la fiche remplie,
 * le navigateur lit les cases, le serveur compare avec les buts et cartons enregistrés.
 */
#[Layout('layouts.espace')]
class VerifierFiche extends Component
{
    use WithFileUploads;

    public Fixture $fixture;

    /** Photo réduite (≈ 1600 px) gardée avec la vérification. */
    public $photo = null;

    public ?array $resultat = null;

    public function mount(Fixture $fixture): void
    {
        abort_unless(auth()->user()->can('gerer', $fixture), 403, 'Ce match ne vous est pas confié.');
        $this->fixture = $fixture;
    }

    /** Positions des cases des fiches imprimées pour ce match (la plus récente d'abord), par code. */
    private function fiches()
    {
        return FicheCochee::where('fixture_id', $this->fixture->id)->latest('id')->limit(10)->get();
    }

    public function comparer(?string $code, array $valeurs, VerificationFiche $service): void
    {
        abort_unless(auth()->user()->can('gerer', $this->fixture), 403);
        $fiche = ($code ? FicheCochee::where('fixture_id', $this->fixture->id)->where('code', strtoupper($code))->first() : null) ?? $this->fiches()->first();
        if (! $fiche) {
            $this->resultat = ['erreur' => 'Aucune fiche à cocher n’a été imprimée pour ce match : imprimez-la d’abord.'];

            return;
        }
        if ($code && strtoupper($code) !== $fiche->code) {
            $this->resultat = ['erreur' => 'Cette fiche appartient à un autre match.'];

            return;
        }
        $this->validate(['photo' => ['nullable', 'image', 'mimes:jpg,jpeg', 'max:4096']]);
        $chemin = null;
        if ($this->photo) {
            $chemin = 'fiches/match-'.$this->fixture->id.'-'.$fiche->code.'-'.Str::random(6).'.jpg';
            Storage::disk('local')->put($chemin, (string) file_get_contents($this->photo->getRealPath()));
            if ($fiche->photo && $fiche->photo !== $chemin) {
                Storage::disk('local')->delete($fiche->photo);   // une seule photo par fiche
            }
        }
        try {
            $r = $service->verifier($fiche, array_map('floatval', array_slice($valeurs, 0, 2000)), auth()->user(), $chemin);
        } catch (\InvalidArgumentException $e) {
            $this->resultat = ['erreur' => $e->getMessage()];

            return;
        }
        $this->photo = null;
        $this->resultat = $r + ['code' => $fiche->code];
    }

    public function render()
    {
        $this->fixture->loadMissing(['equipeDomicile', 'equipeExterieur', 'tournoi']);
        $fiches = $this->fiches();

        return view('livewire.gestion.verifier-fiche', [
            'm' => $this->fixture,
            'layouts' => $fiches->mapWithKeys(fn ($f) => [$f->code => collect($f->layout)->only(['w', 'h', 'marqueurs', 'cases'])])->all(),
            'derniere' => $fiches->first(),
            'verifiee' => $fiches->firstWhere('verifiee_at', '!=', null),
            'module' => rescue(fn () => \Illuminate\Support\Facades\Vite::asset('resources/js/lecture-fiche.js'), null, false),
        ])->title('Vérifier la fiche · '.$this->fixture->equipeDomicile?->nom.' - '.$this->fixture->equipeExterieur?->nom);
    }
}
