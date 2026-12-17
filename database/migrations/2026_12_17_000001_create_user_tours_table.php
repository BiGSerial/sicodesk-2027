<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tutoriais de novidades que cada usuário já viu (docs/TOURS.md). Tabela nova; o `down` só apaga esse registro. */
return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('user_tours')) {
            return;
        }

        Schema::create('user_tours', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('tour_key', 80);
            $table->unsignedSmallInteger('version')->default(1);
            $table->string('status', 16); // done | skipped
            $table->unsignedSmallInteger('last_step')->default(0);
            $table->timestamp('seen_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'tour_key']);
            $table->index(['tour_key', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_tours');
    }
};
