<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('belege', function (Blueprint $t) {
            $t->string('lesekopie_pfad')->nullable();
            $t->string('lesekopie_name')->nullable();
            $t->string('lesekopie_mime', 100)->nullable();
            $t->string('lesekopie_sha256', 64)->nullable();
            $t->json('rechnungsdetails')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('belege', fn (Blueprint $t) => $t->dropColumn(['lesekopie_pfad', 'lesekopie_name', 'lesekopie_mime', 'lesekopie_sha256', 'rechnungsdetails']));
    }
};
