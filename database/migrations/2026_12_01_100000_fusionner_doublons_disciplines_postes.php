<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le remplissage des listes de référence a été relancé plusieurs fois à l'installation : « Basketball »
 * apparaissait 3 fois dans « Discipline / format », de même pour les postes des joueurs.
 * On garde la première ligne de chaque nom, on y rattache les tournois / joueurs des copies, on supprime
 * les copies, puis un index unique empêche que cela se reproduise. Rien d'autre n'est modifié.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->fusionner('type_tournois', [['tournois', 'type_tournoi_id']]);
        $this->fusionner('postes', [['joueurs', 'poste_id']]);
    }

    /** @param  array<int, array{0: string, 1: string}>  $references  [table, colonne] qui pointent vers $table */
    private function fusionner(string $table, array $references): void
    {
        DB::transaction(function () use ($table, $references) {
            $groupes = DB::table($table)->orderBy('id')->get(['id', 'nom'])
                ->groupBy(fn ($l) => mb_strtolower(trim((string) $l->nom)));
            foreach ($groupes as $lignes) {
                if ($lignes->count() < 2) {
                    continue;
                }
                $garde = $lignes->first()->id;
                $copies = $lignes->skip(1)->pluck('id')->all();
                foreach ($references as [$autre, $colonne]) {
                    DB::table($autre)->whereIn($colonne, $copies)->update([$colonne => $garde]);
                }
                DB::table($table)->whereIn('id', $copies)->delete();
            }
        });
        if (! $this->aIndex($table, $table.'_nom_unique')) {
            Schema::table($table, fn (Blueprint $t) => $t->unique('nom'));
        }
    }

    private function aIndex(string $table, string $nom): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn ($i) => $i['name'] === $nom);
    }

    public function down(): void
    {
        foreach (['type_tournois', 'postes'] as $table) {
            if ($this->aIndex($table, $table.'_nom_unique')) {
                Schema::table($table, fn (Blueprint $t) => $t->dropUnique($table.'_nom_unique'));
            }
        }
    }
};
