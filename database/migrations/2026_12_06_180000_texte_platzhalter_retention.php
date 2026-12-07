<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nachweis_texte', function (Blueprint $t) {
            $t->text('hinweise')->nullable();
            $t->string('zusatzfrage', 300)->nullable();
        });
        Schema::table('nachweise', function (Blueprint $t) {
            $t->text('text_gerendert')->nullable();
            $t->text('hinweise_gerendert')->nullable();
            $t->string('zusatzfrage_gerendert', 300)->nullable();
        });
        Schema::table('projekte', function (Blueprint $t) {
            $t->text('beschreibung')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('projekte', fn (Blueprint $t) => $t->dropColumn('beschreibung'));
        Schema::table('nachweise', fn (Blueprint $t) => $t->dropColumn(['text_gerendert', 'hinweise_gerendert', 'zusatzfrage_gerendert']));
        Schema::table('nachweis_texte', fn (Blueprint $t) => $t->dropColumn(['hinweise', 'zusatzfrage']));
    }
};
