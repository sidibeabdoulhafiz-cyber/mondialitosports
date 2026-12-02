<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Journal des e-mails : le moyen qui a porté chaque e-mail (brevo, smtp, sendmail, ou « log » = écrit dans un fichier). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('emails_journal', function (Blueprint $table) {
            $table->string('moyen', 40)->nullable()->after('statut');
        });
    }

    public function down(): void
    {
        Schema::table('emails_journal', function (Blueprint $table) {
            $table->dropColumn('moyen');
        });
    }
};
