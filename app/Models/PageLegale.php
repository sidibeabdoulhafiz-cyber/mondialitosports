<?php

namespace App\Models;

use App\Support\TextesLegaux;
use Illuminate\Database\Eloquent\Model;

/** Page légale (confidentialité, conditions, cookies), modifiable dans l'administration. */
class PageLegale extends Model
{
    protected $table = 'pages_legales';

    protected $fillable = ['slug', 'titre', 'contenu'];

    /** La page enregistrée, ou à défaut le texte par défaut. */
    public static function trouver(string $slug): self
    {
        return static::firstWhere('slug', $slug)
            ?? new static(['slug' => $slug, 'titre' => TextesLegaux::PAGES[$slug] ?? '', 'contenu' => TextesLegaux::defaut($slug)]);
    }

    /** Contenu prêt à afficher : repères {email}, {ville}, {contact} remplacés. */
    public function contenuAffiche(): string
    {
        $c = config('mondialito');

        // Même saisi par l'administration, le contenu est nettoyé : balises de mise en forme seulement, liens http(s),
        // aucun script ni attribut « on… » (protège même si un compte administrateur était compromis).
        $propre = strip_tags((string) $this->contenu, '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><blockquote><a><table><thead><tbody><tr><th><td>');
        $propre = preg_replace_callback('/<(\w+)([^>]*)>/u', function ($m) {
            if (strtolower($m[1]) === 'a' && preg_match('/href\s*=\s*["\']?((?:https?:\/\/|mailto:|\/|\{contact\})[^"\'\s>]*)/i', $m[2], $h)) {
                return '<a href="'.e($h[1]).'" rel="noopener">';
            }

            return '<'.$m[1].'>';
        }, $propre);

        return strtr((string) $propre, [
            '{email}' => e($c['email'] ?? 'notre adresse e-mail'),
            '{ville}' => e($c['ville'] ?? 'Côte d’Ivoire'),
            '{contact}' => route('contact'),
        ]);
    }
}
