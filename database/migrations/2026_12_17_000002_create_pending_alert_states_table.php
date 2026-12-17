<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Aviso diário de pendências: quando cada pessoa confirmou e até quando ele espera (docs/AVISO_DE_PENDENCIAS.md). Tabela nova. */
return new class () extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('pending_alert_states')) {
            return;
        }

        Schema::create('pending_alert_states', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->date('confirmed_on')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_alert_states');
    }
};
