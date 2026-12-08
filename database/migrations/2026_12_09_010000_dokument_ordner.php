<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dokument_ordner', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80)->unique();
            $t->timestamps();
        });
        Schema::table('protokolle', fn (Blueprint $t) => $t->foreignId('ordner_id')->nullable()->constrained('dokument_ordner')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('protokolle', fn (Blueprint $t) => $t->dropConstrainedForeignId('ordner_id'));
        Schema::dropIfExists('dokument_ordner');
    }
};
