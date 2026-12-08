<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projekt_abschluesse', function (Blueprint $t) {
            $t->id();
            $t->foreignId('projekt_id')->constrained('projekte')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('bericht_pfad')->nullable();
            $t->string('bericht_sha256', 64);
            $t->timestamp('wieder_geoeffnet_am')->nullable();
            $t->foreignId('wieder_geoeffnet_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('wieder_geoeffnet_grund', 300)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projekt_abschluesse');
    }
};
