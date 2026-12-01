<?php

namespace App\Services;

use App\Models\Club;
use App\Models\Entraineur;
use App\Models\Equipe;
use App\Models\Joueur;
use App\Models\Sportif;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Rattache chaque inscription à une identité durable :
 *  - une équipe (Equipe, une par tournoi) à son club ;
 *  - une fiche joueur (Joueur, une par équipe) à son sportif ;
 *  - une équipe à son entraîneur.
 *
 * Règles prudentes : deux homonymes ne sont jamais fusionnés au hasard.
 *  - Club : même président et même nom (sans accents ni majuscules).
 *  - Sportif : même nom et prénom, ET même date de naissance, ou déjà passé par le même club.
 *    Sinon une nouvelle carrière est créée ; l'administration peut fusionner deux carrières (journalisé).
 */
class Carrieres
{
    public static function cle(?string ...$parties): string
    {
        return implode('|', array_map(fn ($p) => EffectifService::normaliser($p), $parties));
    }

    private static function slug(string $modele, string $texte): string
    {
        $base = Str::slug($texte) ?: 'fiche';
        $slug = $base;
        $i = 2;
        while ($modele::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    // ---------------------------------------------------------------- Clubs

    public function rattacherClub(Equipe $equipe, ?int $clubId = null): Club
    {
        if ($clubId && ($club = Club::find($clubId)) && (! $club->president_id || $club->president_id === $equipe->president_id)) {
            // choix explicite du président (ou de l'administration)
        } elseif ($equipe->club_id && ($club = Club::find($equipe->club_id))) {
            return $club;
        } else {
            $cle = self::cle($equipe->nom);
            $club = Club::where('cle', $cle)
                ->when($equipe->president_id, fn ($q) => $q->where('president_id', $equipe->president_id), fn ($q) => $q->whereNull('president_id'))
                ->first()
                ?? Club::create(['nom' => $equipe->nom, 'slug' => self::slug(Club::class, $equipe->nom), 'cle' => $cle,
                    'logo' => $equipe->logo, 'ville_id' => $equipe->ville_id, 'president_id' => $equipe->president_id]);
        }
        if ($equipe->club_id !== $club->id) {
            $equipe->forceFill(['club_id' => $club->id])->saveQuietly();
        }

        return $club;
    }

    /** Les clubs d'un président (pour « C'est la suite de… » à l'inscription). */
    public function clubsDe(User $u)
    {
        return Club::where('president_id', $u->id)->orderBy('nom')->get();
    }

    // ---------------------------------------------------------------- Sportifs

    public function rattacherSportif(Joueur $joueur): Sportif
    {
        $joueur->loadMissing('equipe');
        $cle = self::cle($joueur->nom, $joueur->prenom);
        $date = $joueur->date_naissance?->toDateString();

        // Fiche déjà rattachée : on garde la carrière tant que le nom n'a pas changé.
        if ($joueur->sportif_id && ($s = Sportif::find($joueur->sportif_id))) {
            if ($s->cle === $cle) {
                if ($date && ! $s->date_naissance) {
                    $s->update(['date_naissance' => $date]);
                }

                return $s;
            }
            // Nom corrigé : si la carrière ne contient que cette fiche, on la corrige ; sinon on la détache.
            if ($s->joueurs()->whereKeyNot($joueur->id)->doesntExist()) {
                $s->update(['nom' => $joueur->nom, 'prenom' => $joueur->prenom, 'cle' => $cle, 'date_naissance' => $date ?: $s->date_naissance]);

                return $s;
            }
        }

        $clubId = $joueur->equipe?->club_id;
        $candidats = Sportif::where('cle', $cle)->get();
        $choisi = null;
        foreach ($candidats as $c) {
            $memeDate = $date && $c->date_naissance && $c->date_naissance->toDateString() === $date;
            $dateContraire = $date && $c->date_naissance && ! $memeDate;
            $memeClub = $clubId && Joueur::where('sportif_id', $c->id)->whereHas('equipe', fn ($q) => $q->where('club_id', $clubId))->exists();
            // Jamais deux fiches actives d'un même tournoi sur une seule carrière.
            $memeTournoi = $joueur->equipe && Joueur::where('sportif_id', $c->id)->whereKeyNot($joueur->id)
                ->whereHas('equipe', fn ($q) => $q->where('tournoi_id', $joueur->equipe->tournoi_id))->exists();
            if ($dateContraire || $memeTournoi) {
                continue;
            }
            if ($memeDate || $memeClub) {
                $choisi = $c;
                break;
            }
        }
        $choisi ??= Sportif::create(['prenom' => $joueur->prenom, 'nom' => $joueur->nom, 'cle' => $cle, 'date_naissance' => $date,
            'slug' => self::slug(Sportif::class, $joueur->prenom.' '.$joueur->nom)]);
        if ($date && ! $choisi->date_naissance) {
            $choisi->update(['date_naissance' => $date]);
        }
        if ($joueur->photo && ! $choisi->photo) {
            $choisi->update(['photo' => $joueur->photo]);
        }
        if ($joueur->sportif_id !== $choisi->id) {
            $joueur->forceFill(['sportif_id' => $choisi->id])->saveQuietly();
        }

        return $choisi;
    }

    /**
     * Fusionne deux carrières d'un même sportif (doublon) : toutes les fiches passent à $garde, $doublon est supprimé.
     * Refusé si les deux carrières ont une fiche dans un même tournoi (ce seraient deux personnes).
     */
    public function fusionnerSportifs(Sportif $garde, Sportif $doublon, User $par): void
    {
        abort_if($garde->is($doublon), 422, 'Choisissez deux carrières différentes.');
        $tournoisA = Joueur::where('sportif_id', $garde->id)->join('equipes', 'equipes.id', '=', 'joueurs.equipe_id')->pluck('equipes.tournoi_id');
        $tournoisB = Joueur::where('sportif_id', $doublon->id)->join('equipes', 'equipes.id', '=', 'joueurs.equipe_id')->pluck('equipes.tournoi_id');
        if ($tournoisA->intersect($tournoisB)->isNotEmpty()) {
            throw ValidationException::withMessages(['doublon' => 'Ces deux carrières ont chacune une fiche dans le même tournoi : ce sont deux personnes différentes.']);
        }
        DB::transaction(function () use ($garde, $doublon) {
            Joueur::where('sportif_id', $doublon->id)->update(['sportif_id' => $garde->id]);
            $garde->update(['date_naissance' => $garde->date_naissance ?? $doublon->date_naissance, 'photo' => $garde->photo ?? $doublon->photo]);
            $doublon->delete();
        });
        Log::info('Carrières fusionnées', ['garde' => $garde->id, 'doublon' => $doublon->id, 'par' => $par->id]);
    }

    /** Détache une fiche de sa carrière (rattachement erroné) : elle reçoit une carrière à elle. */
    public function detacher(Joueur $joueur): Sportif
    {
        $s = Sportif::create(['prenom' => $joueur->prenom, 'nom' => $joueur->nom, 'cle' => self::cle($joueur->nom, $joueur->prenom),
            'date_naissance' => $joueur->date_naissance, 'photo' => $joueur->photo, 'slug' => self::slug(Sportif::class, $joueur->prenom.' '.$joueur->nom)]);
        $joueur->forceFill(['sportif_id' => $s->id])->saveQuietly();

        return $s;
    }

    // ---------------------------------------------------------------- Entraîneurs

    /** Désigne l'entraîneur d'une équipe ; réutilise celui déjà connu du président s'il porte le même nom. */
    public function definirEntraineur(Equipe $equipe, ?string $prenom, ?string $nom, User $par): ?Entraineur
    {
        $prenom = trim((string) $prenom);
        $nom = trim((string) $nom);
        if ($nom === '') {
            $equipe->forceFill(['entraineur_id' => null])->saveQuietly();

            return null;
        }
        $cle = self::cle($nom, $prenom);
        $e = Entraineur::where('cle', $cle)->where(fn ($q) => $q->where('ajoute_par', $equipe->president_id)
            ->orWhereHas('equipes', fn ($e) => $e->where('club_id', $equipe->club_id ?: 0)->orWhere('president_id', $equipe->president_id ?: 0)))->first()
            ?? Entraineur::create(['prenom' => $prenom, 'nom' => $nom, 'cle' => $cle, 'ajoute_par' => $par->id,
                'slug' => self::slug(Entraineur::class, $prenom.' '.$nom)]);
        $equipe->forceFill(['entraineur_id' => $e->id])->saveQuietly();

        return $e;
    }

    // ---------------------------------------------------------------- Rattrapage

    /** Rattache toutes les équipes et fiches existantes (migration, ou commande carrieres:rattacher). */
    public function rattacherTout(): array
    {
        $n = ['clubs' => 0, 'joueurs' => 0];
        Equipe::orderBy('id')->whereNull('club_id')->each(function (Equipe $e) use (&$n) {
            $this->rattacherClub($e);
            $n['clubs']++;
        });
        Joueur::with('equipe')->orderBy('id')->whereNull('sportif_id')->each(function (Joueur $j) use (&$n) {
            $this->rattacherSportif($j);
            $n['joueurs']++;
        });

        return $n;
    }
}
