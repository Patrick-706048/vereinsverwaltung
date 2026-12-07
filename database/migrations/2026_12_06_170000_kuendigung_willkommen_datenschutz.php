<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personen', function (Blueprint $t) {
            $t->date('austritt_zum')->nullable();
            $t->timestamp('anonymisiert_am')->nullable();
        });
        Schema::create('kuendigungen', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email');
            $t->text('grund')->nullable();
            $t->date('wunschdatum')->nullable();
            $t->string('token_hash', 64)->nullable()->unique();
            $t->timestamp('bestaetigt_am')->nullable();
            $t->string('status', 20)->default('neu');
            $t->foreignId('person_id')->nullable()->constrained('personen')->nullOnDelete();
            $t->date('austritt_zum')->nullable();
            $t->foreignId('bearbeitet_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('bearbeitet_am')->nullable();
            $t->timestamps();
        });
        Schema::create('willkommen_texte', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('version')->unique();
            $t->string('titel');
            $t->text('text');
            $t->foreignId('erstellt_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('datenschutz_protokoll', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->unsignedBigInteger('person_id')->nullable();
            $t->string('aktion', 60);
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('datenschutz_protokoll');
        Schema::dropIfExists('willkommen_texte');
        Schema::dropIfExists('kuendigungen');
        Schema::table('personen', fn (Blueprint $t) => $t->dropColumn(['austritt_zum', 'anonymisiert_am']));
    }
};
