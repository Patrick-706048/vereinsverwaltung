<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('art', 10);
            $t->text('text');
            $t->string('seite', 200)->nullable();
            $t->string('status', 20)->default('neu');
            $t->boolean('verdacht')->default(false);
            $t->text('antwort')->nullable();
            $t->text('vorschlag')->nullable();
            $t->string('commit', 40)->nullable();
            $t->foreignId('entschieden_von_user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('entschieden_am')->nullable();
            $t->timestamps();
            $t->index(['status', 'created_at']);
        });
        Schema::create('feedback_ereignisse', function (Blueprint $t) {
            $t->id();
            $t->foreignId('feedback_id')->constrained('feedback')->cascadeOnDelete();
            $t->string('quelle', 10);
            $t->string('aktion', 40);
            $t->json('details')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('feedback_ereignisse');
        Schema::dropIfExists('feedback');
    }
};
