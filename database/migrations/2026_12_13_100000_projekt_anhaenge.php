<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projekt_anhaenge', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projekt_id')->constrained('projekte')->cascadeOnDelete();
            $t->string('art', 10); // link oder datei
            $t->string('titel', 120);
            $t->string('url', 500)->nullable();
            $t->string('datei_pfad')->nullable();
            $t->string('datei_name')->nullable();
            $t->string('datei_sha256', 64)->nullable();
            $t->foreignId('hinzugefuegt_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projekt_anhaenge');
    }
};
