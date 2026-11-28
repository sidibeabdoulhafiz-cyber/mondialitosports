<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoteCandidat extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['photo'];

    protected $fillable = ['vote_id', 'nom', 'precision', 'photo', 'ordre'];

    public function vote(): BelongsTo
    {
        return $this->belongsTo(Vote::class);
    }

    public function initiales(): string
    {
        return collect(preg_split('/\s+/', trim($this->nom)))->filter()->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');
    }
}
