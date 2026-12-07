<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beitrittsantraege', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->string('strasse')->nullable();
            $t->string('plz', 10)->nullable();
            $t->string('ort')->nullable();
            $t->date('geburtsdatum');
            $t->string('sorgeberechtigte_name')->nullable();
            $t->string('sorgeberechtigte_email')->nullable();
            $t->text('bemerkung')->nullable();
            $t->string('token_hash', 64)->nullable()->unique();
            $t->timestamp('datenschutz_gelesen_am');
            $t->timestamp('bestaetigt_am')->nullable();
            $t->string('status', 20)->default('neu');
            $t->foreignId('bearbeitet_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('bearbeitet_am')->nullable();
            $t->timestamps();
            $t->index(['status', 'bestaetigt_am']);
        });
        Schema::create('protokolle', function (Blueprint $t) {
            $t->id();
            $t->string('titel');
            $t->string('art', 30);
            $t->date('datum');
            $t->string('datei_pfad');
            $t->string('datei_name');
            $t->string('datei_sha256', 64);
            $t->foreignId('hochgeladen_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protokolle');
        Schema::dropIfExists('beitrittsantraege');
    }
};
