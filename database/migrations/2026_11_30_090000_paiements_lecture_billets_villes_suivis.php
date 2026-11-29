<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * - Paiements : date et heure lues sur le reçu, résultat de la lecture automatique de la capture, adresse IP de l'envoi.
 * - Billets : un nom par billet dans une commande de plusieurs billets.
 * - Tournois : règlement en PDF.
 * - Villes : clé de comparaison (sans accents, majuscules ni espaces en trop), doublons fusionnés, clé unique.
 * - Suivi d'un tournoi par un navigateur abonné aux alertes.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('paiements', function (Blueprint $table) {
            if (! Schema::hasColumn('paiements', 'paye_at')) {
                $table->dateTime('paye_at')->nullable()->after('telephone');
            }
            if (! Schema::hasColumn('paiements', 'lecture_auto')) {
                $table->json('lecture_auto')->nullable();
            }
            if (! Schema::hasColumn('paiements', 'soumis_ip')) {
                $table->string('soumis_ip', 45)->nullable();
            }
        });

        Schema::table('commandes_billets', function (Blueprint $table) {
            if (! Schema::hasColumn('commandes_billets', 'titulaires')) {
                $table->json('titulaires')->nullable()->after('titulaire');
            }
        });

        Schema::table('tournois', function (Blueprint $table) {
            if (! Schema::hasColumn('tournois', 'reglement_pdf')) {
                $table->string('reglement_pdf')->nullable();
            }
        });

        if (! Schema::hasColumn('villes', 'cle')) {
            Schema::table('villes', fn (Blueprint $table) => $table->string('cle', 150)->nullable()->after('nom'));
        }
        $this->fusionnerVilles();
        if (! Schema::hasIndex('villes', 'villes_cle_unique')) {
            Schema::table('villes', fn (Blueprint $table) => $table->unique('cle'));
        }

        if (! Schema::hasTable('suivis_tournois')) {
            Schema::create('suivis_tournois', function (Blueprint $table) {
                $table->id();
                $table->foreignId('abonnement_push_id')->constrained('abonnements_push')->cascadeOnDelete();
                $table->foreignId('tournoi_id')->constrained('tournois')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['abonnement_push_id', 'tournoi_id']);
            });
        }
        Schema::table('notifications_push', function (Blueprint $table) {
            if (! Schema::hasColumn('notifications_push', 'cible_tournoi_id')) {
                $table->foreignId('cible_tournoi_id')->nullable()->after('cible_abonnement_id')->constrained('tournois')->nullOnDelete();
            }
        });
    }

    /** Garde la plus ancienne de chaque groupe de doublons et y rattache équipes et tournois. */
    private function fusionnerVilles(): void
    {
        $groupes = [];
        foreach (DB::table('villes')->orderBy('id')->get(['id', 'nom']) as $v) {
            $groupes[\App\Models\Ville::cle($v->nom)][] = $v;
        }
        foreach ($groupes as $cle => $villes) {
            $garde = array_shift($villes);
            DB::table('villes')->where('id', $garde->id)->update(['cle' => $cle, 'nom' => \App\Models\Ville::nettoyer($garde->nom)]);
            foreach ($villes as $doublon) {
                DB::table('equipes')->where('ville_id', $doublon->id)->update(['ville_id' => $garde->id]);
                DB::table('tournois')->where('ville_id', $doublon->id)->update(['ville_id' => $garde->id]);
                DB::table('villes')->where('id', $doublon->id)->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('suivis_tournois');
        Schema::table('notifications_push', fn (Blueprint $t) => $t->dropConstrainedForeignId('cible_tournoi_id'));
        Schema::table('villes', function (Blueprint $t) {
            $t->dropUnique(['cle']);
            $t->dropColumn('cle');
        });
        Schema::table('tournois', fn (Blueprint $t) => $t->dropColumn('reglement_pdf'));
        Schema::table('commandes_billets', fn (Blueprint $t) => $t->dropColumn('titulaires'));
        Schema::table('paiements', fn (Blueprint $t) => $t->dropColumn(['paye_at', 'lecture_auto', 'soumis_ip']));
    }
};
