<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Actualite extends Model
{
    use \App\Models\Concerns\NettoieImages;

    /** Images effacées du disque quand on les remplace ou supprime l'élément. */
    protected array $colonnesImages = ['image'];

    protected $fillable = [
        'cadrage',
        'user_id',
        'titre',
        'resume',
        'slug',
        'categorie',
        'mots_cles',
        'image',
        'contenu',
        'est_publie',
        'a_la_une',
        'published_at',
        'tournoi_id',
        'fixture_id',
    ];

    /** Position CSS de la photo recadrée (object-position) : haut = visages visibles. */
    public function getPositionImageAttribute(): string
    {
        return ['haut' => '50% 18%', 'centre' => '50% 50%', 'bas' => '50% 85%'][$this->cadrage ?? 'haut'] ?? '50% 18%';
    }

    protected $casts = [
        'published_at' => 'datetime',
        'est_publie' => 'boolean',
        'a_la_une' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (Actualite $a) {
            // Adresse lisible et unique : /actualites/finale-a-toumodi, /actualites/finale-a-toumodi-2…
            $base = Str::slug($a->slug ?: $a->titre) ?: 'actualite';
            $slug = $base;
            $n = 2;
            while (static::where('slug', $slug)->when($a->exists, fn ($q) => $q->whereKeyNot($a->getKey()))->exists()) {
                $slug = $base.'-'.$n++;
            }
            $a->slug = $slug;
            $a->user_id ??= auth()->id() ?? User::where('role', 'admin')->value('id');
            $a->mots_cles = static::normaliserMotsCles($a->mots_cles);
            if ($a->est_publie && ! $a->published_at) {
                $a->published_at = now();
            }
        });

        // Alerte : nouvel article (publication différée : voir la commande push:articles-programmes)
        static::saved(function (Actualite $a) {
            if ($a->est_publie && ($a->wasRecentlyCreated || $a->wasChanged(['est_publie', 'published_at']))) {
                \App\Events\ActualitePubliee::dispatch($a);
            }
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopePubliees(Builder $q): Builder
    {
        return $q->where('est_publie', true)->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }

    /**
     * Contenu affiché : mise en forme simple (paragraphes, **gras**, ## intertitres, listes, liens)
     * convertie en HTML sûr · le HTML brut et les liens « javascript: » sont neutralisés.
     */
    public function getContenuHtmlAttribute(): string
    {
        $texte = (string) $this->contenu;
        if (static::estAncienHtml($texte)) {
            // Anciens articles saisis en HTML : on ne garde que les balises de mise en forme, sans attributs
            // (hormis les liens http/https), ce qui neutralise scripts et « javascript: ».
            $propre = strip_tags($texte, '<p><br><strong><b><em><i><ul><ol><li><h2><h3><blockquote><a>');
            $propre = preg_replace_callback('/<(\w+)([^>]*)>/u', function ($m) {
                if (strtolower($m[1]) === 'a' && preg_match('/href\s*=\s*["\']?(https?:\/\/[^"\'\s>]+)/i', $m[2], $h)) {
                    return '<a href="'.e($h[1]).'" rel="noopener nofollow" target="_blank">';
                }

                return '<'.$m[1].'>';
            }, $propre);

            return $propre;
        }

        return (string) Str::markdown($texte, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'renderer' => ['soft_break' => "<br>\n"],
        ]);
    }

    /** Description courte pour Google et les partages : le résumé, sinon le début du texte. */
    public function getExtraitAttribute(): string
    {
        $texte = (string) $this->contenu;
        $base = $this->resume ?: (static::estAncienHtml($texte)
            ? strip_tags(str_replace('<', ' <', $texte))              // ancien contenu en HTML
            : strip_tags(Str::markdown($texte, ['html_input' => 'strip'])));

        return Str::limit(trim(preg_replace('/\s+/', ' ', $base)), 158, '…');
    }

    /** @return array<int, string> */
    public function getListeMotsClesAttribute(): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->mots_cles))));
    }

    /** Contenu saisi en HTML (anciens articles) plutôt qu'en texte simple. */
    protected static function estAncienHtml(string $texte): bool
    {
        return (bool) preg_match('/<(p|br|h[1-6]|ul|ol|li|strong|em|div|blockquote)\b/i', $texte);
    }

    public static function normaliserMotsCles(?string $mots): ?string
    {
        $liste = collect(preg_split('/[,;\n]+/', (string) $mots))
            ->map(fn ($m) => trim(preg_replace('/\s+/', ' ', $m)))
            ->filter(fn ($m) => mb_strlen($m) >= 2)
            ->unique(fn ($m) => Str::slug($m))
            ->take(10);

        return $liste->isEmpty() ? null : $liste->implode(', ');
    }

    public function tournoi(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Tournoi::class);
    }

    public function fixture(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Fixture::class);
    }
}
