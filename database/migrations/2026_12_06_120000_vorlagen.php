<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vorlage_bereiche', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projektreihe_id')->constrained('projektreihen')->cascadeOnDelete();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('vorlage_aufgaben', function (Blueprint $t) {
            $t->id();
            $t->foreignId('vorlage_bereich_id')->constrained('vorlage_bereiche')->cascadeOnDelete();
            $t->string('titel');
            $t->integer('tage_vor_termin')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vorlage_aufgaben');
        Schema::dropIfExists('vorlage_bereiche');
    }
};
