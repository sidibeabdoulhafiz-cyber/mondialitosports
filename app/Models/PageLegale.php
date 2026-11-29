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

        return strtr((string) $this->contenu, [
            '{email}' => e($c['email'] ?? 'notre adresse e-mail'),
            '{ville}' => e($c['ville'] ?? 'Côte d’Ivoire'),
            '{contact}' => route('contact'),
        ]);
    }
}
