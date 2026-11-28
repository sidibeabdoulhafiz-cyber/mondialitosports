<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Poule extends Model
{
    protected $fillable = [
        'tournoi_id',
        'phase_id',
        'nom',
    ];

    public function classements()
    {
        return $this->hasMany(Classement::class);
    }

    public function tournoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    /** @deprecated ancien nom (faute de frappe), conservé pour compatibilité */
    public function tounoi()
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function phase()
    {
        return $this->belongsTo(Phase::class);
    }
    public function fixtures()
    {
        return $this->hasMany(Fixture::class);
    }

    public function equipes()
    {
        return $this->hasMany(Equipe::class);
    }

    public function qualifications()
    {
        return $this->hasMany(Qualification::class);
    }
}
