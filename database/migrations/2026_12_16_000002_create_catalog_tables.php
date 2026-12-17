<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        // Unidade afetada pelo chamado (SP, ES ou qualquer outra). A equipe vê os chamados das unidades que atende; cada uma tem o seu calendário.
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique();
            $table->string('name', 80)->unique();
            $table->string('hint')->nullable();
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        // Quem executa: desenvolvimento, infraestrutura, dados, suporte… Cada atendente pode estar em mais de uma.
        Schema::create('teams', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('hint')->nullable();
            $table->string('icon', 40)->default('ri-team-line');
            $table->string('tone', 12)->default('teal');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('team_user', function (Blueprint $table) {
            $table->foreignId('team_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['team_id', 'user_id']);
        });

        // Catálogo de serviços em até três níveis: categoria › subcategoria › sub-tópico.
        // Equipe, natureza e "pede tela e código de erro" valem para os filhos que não definirem os seus.
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories');
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('name', 80);
            $table->string('hint')->nullable();
            $table->string('icon', 40)->nullable();
            $table->foreignId('team_id')->nullable()->constrained();
            $table->string('nature', 20)->nullable();
            $table->boolean('asks_system')->nullable();
            $table->json('fields')->nullable(); // perguntas próprias: [{label, type: text|textarea|date, required, hint}]
            $table->boolean('requires_files')->nullable(); // exige anexo (ex.: fluxo, tela, planilha)
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['parent_id', 'name']);
            $table->index(['level', 'active']);
        });

        foreach (['root_causes', 'rejection_reasons'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name', 80)->unique();
                $table->string('hint')->nullable();
                $table->boolean('active')->default(true);
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();
            });
        }

        Schema::create('difficulties', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80)->unique();
            $table->string('hint')->nullable();
            $table->unsignedSmallInteger('points');
            $table->boolean('active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('priority', 20)->unique();
            $table->unsignedInteger('triage_minutes');
            $table->unsignedInteger('fix_minutes');
            $table->unsignedInteger('support_minutes');
            $table->timestamps();
        });

        Schema::create('calendars', function (Blueprint $table) {
            $table->id();
            $table->string('region', 10)->unique(); // código da unidade
            $table->json('week'); // dia ISO (1-7) => [[início, fim], …]
            $table->timestamps();
        });

        Schema::create('calendar_holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('name', 80);
            $table->unique(['calendar_id', 'date']);
        });
    }

    public function down(): void
    {
        foreach (['calendar_holidays', 'calendars', 'sla_policies', 'difficulties', 'rejection_reasons', 'root_causes', 'categories', 'team_user', 'teams', 'units'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
