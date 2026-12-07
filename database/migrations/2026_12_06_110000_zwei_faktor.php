<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->text('totp_secret')->nullable();
            $t->timestamp('totp_bestaetigt_am')->nullable();
            $t->unsignedBigInteger('totp_letzter_schritt')->nullable();
            $t->text('totp_wiederherstellung')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['totp_secret', 'totp_bestaetigt_am', 'totp_letzter_schritt', 'totp_wiederherstellung']));
    }
};
