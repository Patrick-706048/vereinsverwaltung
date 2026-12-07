<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('belege', function (Blueprint $t) {
            $t->id();
            $t->string('titel');
            $t->string('lieferant')->nullable();
            $t->string('rechnungsnummer')->nullable();
            $t->string('iban', 40)->nullable();
            $t->bigInteger('betrag_cent');
            $t->date('rechnungsdatum');
            $t->date('faelligkeit')->nullable();
            $t->string('status', 30);
            $t->foreignId('eingereicht_von_user_id')->constrained('users');
            $t->foreignId('projekt_id')->nullable()->constrained('projekte')->nullOnDelete();
            $t->string('datei_pfad');
            $t->string('datei_name');
            $t->string('datei_mime', 100);
            $t->string('datei_sha256', 64);
            $t->boolean('e_rechnung')->default(false);
            $t->timestamp('bezahlt_am')->nullable();
            $t->timestamp('erstattet_am')->nullable();
            $t->foreignId('erstattet_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('storniert_am')->nullable();
            $t->string('storno_grund')->nullable();
            $t->timestamps();
            $t->index(['status', 'rechnungsdatum']);
        });
        Schema::create('beleg_protokoll', function (Blueprint $t) {
            $t->id();
            $t->foreignId('beleg_id')->constrained('belege')->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('aktion');
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beleg_protokoll');
        Schema::dropIfExists('belege');
    }
};
