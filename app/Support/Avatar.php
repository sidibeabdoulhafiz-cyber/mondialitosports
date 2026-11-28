<?php

namespace App\Support;

/** Pastille aux initiales (image SVG en ligne) pour une équipe ou une personne sans photo. */
final class Avatar
{
    public static function initiales(?string $nom): string
    {
        $mots = preg_split('/\s+/', trim((string) $nom)) ?: [];
        $i = collect($mots)->filter()->reject(fn ($m) => in_array(mb_strtolower($m), ['fc', 'as', 'de', 'du', 'la', 'le', 'les'], true) && count($mots) > 1)
            ->take(2)->map(fn ($m) => mb_strtoupper(mb_substr($m, 0, 1)))->implode('');

        return $i !== '' ? $i : '?';
    }

    public static function url(?string $nom): string
    {
        $texte = htmlspecialchars(self::initiales($nom), ENT_QUOTES);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="32" fill="#E8EBFF"/>'
            .'<text x="32" y="38" font-family="Arial, sans-serif" font-size="22" font-weight="700" fill="#000A67" text-anchor="middle">'.$texte.'</text></svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
