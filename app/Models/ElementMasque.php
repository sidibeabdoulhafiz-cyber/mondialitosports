<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Un paiement, un billet ou une licence caché par l'utilisateur dans son espace. */
class ElementMasque extends Model
{
    protected $table = 'elements_masques';

    protected $fillable = ['user_id', 'type', 'element_id'];

    public const TYPES = ['paiement', 'billet', 'licence'];

    /** Identifiants cachés par cet utilisateur pour ce type. */
    public static function ids(int $userId, string $type): array
    {
        return static::where('user_id', $userId)->where('type', $type)->pluck('element_id')->all();
    }
}
