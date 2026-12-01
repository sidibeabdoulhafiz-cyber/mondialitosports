<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Décision de qualification d'une équipe à la fin d'une phase, avec son explication (une seule par équipe et par phase). */
class DecisionQualification extends Model
{
    protected $table = 'decisions_qualification';

    protected $fillable = ['tournoi_id', 'phase_id', 'equipe_id', 'decision', 'explication'];

    public const LIBELLES = ['qualifiee' => 'Qualifiée', 'eliminee' => 'Éliminée', 'exemptee' => 'Exemptée', 'repechee' => 'Repêchée', 'champion' => 'Championne'];

    public function equipe()
    {
        return $this->belongsTo(Equipe::class);
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }
}
