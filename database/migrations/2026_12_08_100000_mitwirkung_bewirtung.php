<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('personen', function (Blueprint $t) {
            $t->boolean('mitwirkung')->default(true);
            $t->boolean('bewirtung')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('personen', fn (Blueprint $t) => $t->dropColumn(['mitwirkung', 'bewirtung']));
    }
};
