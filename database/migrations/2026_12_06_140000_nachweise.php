<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nachweis_texte', function (Blueprint $t) {
            $t->id();
            $t->string('art', 20);
            $t->unsignedInteger('version');
            $t->string('titel');
            $t->text('text');
            $t->string('anhang_pfad')->nullable();
            $t->string('anhang_name')->nullable();
            $t->foreignId('erstellt_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['art', 'version']);
        });
        Schema::create('nachweise', function (Blueprint $t) {
            $t->id();
            $t->string('art', 20);
            $t->foreignId('person_id')->constrained('personen')->cascadeOnDelete();
            $t->foreignId('projekt_id')->nullable()->constrained('projekte')->cascadeOnDelete();
            $t->unsignedSmallInteger('jahr')->nullable();
            $t->foreignId('text_id')->constrained('nachweis_texte');
            $t->string('token_hash', 64)->nullable()->unique();
            $t->timestamp('gesendet_am')->nullable();
            $t->timestamp('gueltig_bis')->nullable();
            $t->timestamp('unterzeichnet_am')->nullable();
            $t->string('unterzeichner_name')->nullable();
            $t->boolean('sorgeberechtigt')->default(false);
            $t->boolean('zustimmung_oeffentlich')->nullable();
            $t->string('weg', 10)->nullable();
            $t->foreignId('erfasst_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('unterschrift_pfad')->nullable();
            $t->string('dokument_pfad')->nullable();
            $t->timestamp('widerrufen_am')->nullable();
            $t->timestamps();
            $t->index(['art', 'person_id', 'projekt_id', 'jahr']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nachweise');
        Schema::dropIfExists('nachweis_texte');
    }
};
