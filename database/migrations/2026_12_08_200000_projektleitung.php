<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projekte', fn (Blueprint $t) => $t->foreignId('leitung_user_id')->nullable()->constrained('users')->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('projekte', fn (Blueprint $t) => $t->dropConstrainedForeignId('leitung_user_id'));
    }
};
