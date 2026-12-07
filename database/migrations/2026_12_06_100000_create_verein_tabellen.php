<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->json('funktionen')->nullable();
        });
        Schema::create('personen', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->nullable();
            $t->boolean('ist_mitglied')->default(false);
            $t->date('geburtsdatum')->nullable();
            $t->string('sorgeberechtigte_email')->nullable();
            $t->timestamps();
        });
        Schema::create('projektreihen', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->timestamps();
        });
        Schema::create('projekte', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projektreihe_id')->constrained('projektreihen')->cascadeOnDelete();
            $t->string('name');
            $t->date('termin');
            $t->timestamps();
        });
        Schema::create('bereiche', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projekt_id')->constrained('projekte')->cascadeOnDelete();
            $t->string('name');
            $t->foreignId('verantwortlich_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('aufgaben', function (Blueprint $t) {
            $t->id();
            $t->foreignId('bereich_id')->constrained('bereiche')->cascadeOnDelete();
            $t->string('titel');
            $t->integer('tage_vor_termin')->nullable();
            $t->timestamp('erledigt_am')->nullable();
            $t->timestamps();
        });
        Schema::create('projekt_person', function (Blueprint $t) {
            $t->foreignId('projekt_id')->constrained('projekte')->cascadeOnDelete();
            $t->foreignId('person_id')->constrained('personen')->cascadeOnDelete();
            $t->primary(['projekt_id', 'person_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projekt_person');
        Schema::dropIfExists('aufgaben');
        Schema::dropIfExists('bereiche');
        Schema::dropIfExists('projekte');
        Schema::dropIfExists('projektreihen');
        Schema::dropIfExists('personen');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('funktionen'));
    }
};
