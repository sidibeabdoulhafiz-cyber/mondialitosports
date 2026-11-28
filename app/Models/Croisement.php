<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Croisement extends Model
{
    protected $fillable = [
        'tournoi_id',
        'phase_id',
        'fixture_id',
        'equipe1_id',
        'equipe2_id',
        'gagnant_id',
        'position_croisement',
    ];

    //relations
    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }

    public function fixture()
    {
        return $this->belongsTo(Fixture::class);
    }

    public function equipe1()
    {
        return $this->belongsTo(Equipe::class, 'equipe1_id');
    }

    public function equipe2()
    {
        return $this->belongsTo(Equipe::class, 'equipe2_id');
    }

    public function gagnant()
    {
        return $this->belongsTo(Equipe::class, 'gagnant_id');
    }
}
