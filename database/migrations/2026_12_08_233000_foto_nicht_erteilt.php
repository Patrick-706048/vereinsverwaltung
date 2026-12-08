<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nachweise', fn (Blueprint $t) => $t->timestamp('abgelehnt_am')->nullable());
    }

    public function down(): void
    {
        Schema::table('nachweise', fn (Blueprint $t) => $t->dropColumn('abgelehnt_am'));
    }
};
