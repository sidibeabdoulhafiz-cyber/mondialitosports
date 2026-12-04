<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

/**
 * Sauvegardes faites par l'application elle-même (en plus de celles de l'hébergeur) :
 * - base de données : export SQL complet compressé (.sql.gz), chaque jour ;
 * - fichiers envoyés (photos, logos, reçus, fiches) : archive .zip, chaque semaine.
 * Rangées dans storage/app/private/sauvegardes (jamais accessibles depuis le web), les plus anciennes sont effacées.
 * verifier() relit une sauvegarde de la base : elle doit contenir toutes les tables et toutes leurs lignes.
 */
class Sauvegarde
{
    public const DOSSIER = 'sauvegardes';

    private function disque()
    {
        return Storage::disk('local');
    }

    public function chemin(string $nom): string
    {
        return $this->disque()->path(self::DOSSIER.'/'.basename($nom));
    }

    /** Liste des sauvegardes, la plus récente d'abord : [nom, taille, date]. */
    public function liste(): array
    {
        return collect($this->disque()->files(self::DOSSIER))
            ->filter(fn ($f) => preg_match('/\.(sql\.gz|zip)$/', $f))
            ->map(fn ($f) => ['nom' => basename($f), 'taille' => $this->disque()->size($f), 'date' => $this->disque()->lastModified($f)])
            ->sortByDesc('date')->values()->all();
    }

    /** @return string[] tables de l'application (sans les tables techniques de SQLite) */
    private function tables(): array
    {
        return collect(Schema::getTableListing(schemaQualified: false))
            ->map(fn ($t) => str_contains($t, '.') ? substr($t, strrpos($t, '.') + 1) : $t)
            ->reject(fn ($t) => str_starts_with($t, 'sqlite_'))->values()->all();
    }

    /** Export complet de la base. Retourne le nom du fichier. */
    public function base(): string
    {
        $this->disque()->makeDirectory(self::DOSSIER);
        $nom = 'base-'.now()->format('Y-m-d-His').'.sql.gz';
        $gz = gzopen($this->chemin($nom), 'wb6');
        $pdo = DB::connection()->getPdo();
        $mysql = DB::getDriverName() === 'mysql' || DB::getDriverName() === 'mariadb';
        gzwrite($gz, "-- Sauvegarde Mondialito Sports du ".now()->format('d/m/Y H:i')."\n".($mysql ? "SET FOREIGN_KEY_CHECKS=0;\nSET NAMES utf8mb4;\n" : "PRAGMA foreign_keys=OFF;\n"));
        foreach ($this->tables() as $table) {
            $q = $mysql ? '`'.$table.'`' : '"'.$table.'"';
            $creation = $mysql ? (array) DB::selectOne('SHOW CREATE TABLE '.$q) : ['sql' => DB::selectOne("select sql from sqlite_master where type = 'table' and name = ?", [$table])?->sql];
            gzwrite($gz, "\n-- Table ".$table."\nDROP TABLE IF EXISTS ".$q.";\n".(end($creation) ?: '').";\n");
            $n = 0;
            foreach (DB::table($table)->cursor() as $ligne) {
                $valeurs = array_map(fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $pdo->quote((string) $v)), (array) $ligne);
                gzwrite($gz, 'INSERT INTO '.$q.' VALUES ('.implode(',', $valeurs).");\n");
                $n++;
            }
            gzwrite($gz, '-- '.$n." ligne(s)\n");
        }
        gzwrite($gz, $mysql ? "SET FOREIGN_KEY_CHECKS=1;\n-- Fin\n" : "-- Fin\n");
        gzclose($gz);
        $this->nettoyer('base-', (int) config('mondialito.sauvegardes.base', 7));

        return $nom;
    }

    /** Archive des fichiers envoyés (storage/app/public et storage/app/private, sans les sauvegardes). */
    public function fichiers(): ?string
    {
        if (! class_exists(ZipArchive::class)) {
            return null;
        }
        $this->disque()->makeDirectory(self::DOSSIER);
        $nom = 'fichiers-'.now()->format('Y-m-d-His').'.zip';
        $zip = new ZipArchive;
        $zip->open($this->chemin($nom), ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach (['public' => Storage::disk('public'), 'private' => $this->disque()] as $prefixe => $disque) {
            foreach ($disque->allFiles() as $f) {
                if (str_starts_with($f, self::DOSSIER.'/') || str_starts_with($f, 'livewire-tmp/') || str_starts_with(basename($f), '.')) {
                    continue;
                }
                $zip->addFile($disque->path($f), $prefixe.'/'.$f);
            }
        }
        $zip->close();
        $this->nettoyer('fichiers-', (int) config('mondialito.sauvegardes.fichiers', 4));

        return $nom;
    }

    /**
     * Relit une sauvegarde de la base et la compare à la base actuelle.
     *
     * @return array{ok: bool, tables: int, lignes: int, manquantes: string[], message: string}
     */
    public function verifier(string $nom): array
    {
        $chemin = $this->chemin($nom);
        if (! str_ends_with($nom, '.sql.gz') || ! is_file($chemin)) {
            return ['ok' => false, 'tables' => 0, 'lignes' => 0, 'manquantes' => [], 'message' => 'Sauvegarde introuvable.'];
        }
        $gz = gzopen($chemin, 'rb');
        $tables = [];
        $lignes = 0;
        $fin = false;
        while (($l = gzgets($gz, 1 << 20)) !== false) {
            if (preg_match('/^-- Table (\S+)/', $l, $m)) {
                $tables[] = $m[1];
            } elseif (str_starts_with($l, 'INSERT INTO ')) {
                $lignes++;
            } elseif (str_starts_with($l, '-- Fin')) {
                $fin = true;
            }
        }
        gzclose($gz);
        $manquantes = array_values(array_diff($this->tables(), $tables));
        $ok = $fin && ! $manquantes && $tables;

        return ['ok' => $ok, 'tables' => count($tables), 'lignes' => $lignes, 'manquantes' => $manquantes,
            'message' => $ok ? 'Sauvegarde complète et lisible : '.count($tables).' tables, '.number_format($lignes, 0, ',', ' ').' lignes.'
                : (! $fin ? 'Sauvegarde coupée (fichier incomplet).' : 'Tables absentes de la sauvegarde : '.implode(', ', $manquantes).'.')];
    }

    private function nettoyer(string $prefixe, int $garder): void
    {
        collect($this->liste())->filter(fn ($f) => str_starts_with($f['nom'], $prefixe))->slice(max(1, $garder))
            ->each(fn ($f) => $this->disque()->delete(self::DOSSIER.'/'.$f['nom']));
    }
}
