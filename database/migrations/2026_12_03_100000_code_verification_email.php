<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lot 42 : confirmation de l'adresse e-mail par un code à 6 chiffres. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_code')->nullable();          // code chiffré, jamais en clair
            $table->timestamp('email_code_expire_at')->nullable();
            $table->unsignedTinyInteger('email_code_essais')->default(0);
            $table->timestamp('email_code_envoye_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['email_code', 'email_code_expire_at', 'email_code_essais', 'email_code_envoye_at']));
    }
};
