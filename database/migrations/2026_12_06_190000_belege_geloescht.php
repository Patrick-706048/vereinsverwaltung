<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('belege', fn (Blueprint $t) => $t->timestamp('geloescht_am')->nullable());
    }

    public function down(): void
    {
        Schema::table('belege', fn (Blueprint $t) => $t->dropColumn('geloescht_am'));
    }
};
