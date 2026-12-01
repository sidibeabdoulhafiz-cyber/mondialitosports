<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/** Chemin sur le disque des photos et documents envoyés (disque « public », où qu'il soit rangé). */
final class Fichiers
{
    public static function chemin(string $relatif = ''): string
    {
        return rtrim(Storage::disk('public')->path($relatif), DIRECTORY_SEPARATOR.'/');
    }
}
