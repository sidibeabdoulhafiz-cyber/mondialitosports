<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Journal d'audit de la compétition : tirages préparés, publiés, refaits (avec motif), tours clôturés, programmation. */
class JournalCompetition extends Model
{
    protected $table = 'journal_competition';

    protected $fillable = ['tournoi_id', 'user_id', 'action', 'details'];

    public static function noter(Tournoi $t, ?User $u, string $action, string $details): self
    {
        return static::create(['tournoi_id' => $t->id, 'user_id' => $u?->id, 'action' => $action, 'details' => mb_substr($details, 0, 5000)]);
    }

    public function auteur()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
