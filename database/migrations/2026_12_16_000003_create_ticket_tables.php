<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('ticket_counters', function (Blueprint $table) {
            $table->unsignedSmallInteger('year')->primary();
            $table->unsignedInteger('last_number')->default(0);
        });

        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique();
            $table->string('region', 10); // código da unidade afetada
            $table->string('title', 160);
            $table->text('description');
            $table->foreignId('category_id')->constrained();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories');
            $table->foreignId('topic_id')->nullable()->constrained('categories');
            $table->foreignId('team_id')->nullable()->constrained(); // equipe que executa: vem do catálogo, o gestor pode trocar
            $table->json('details')->nullable(); // respostas às perguntas da categoria: [{label, value}]
            $table->string('screen', 190)->nullable();
            $table->string('error_ref', 60)->nullable();
            $table->string('impact', 20);
            $table->string('status', 20)->index();
            $table->string('nature', 20)->nullable();
            $table->string('priority', 20);
            $table->unsignedTinyInteger('priority_weight');
            $table->foreignId('difficulty_id')->nullable()->constrained();
            $table->unsignedSmallInteger('points')->nullable(); // cópia: mudar o catálogo não reescreve o passado
            $table->foreignUuid('requester_id')->constrained('users');
            $table->foreignUuid('assignee_id')->nullable()->constrained('users');
            $table->unsignedInteger('queue_position')->nullable()->index();

            $table->timestamp('triage_due_at')->nullable();
            $table->timestamp('triaged_at')->nullable();
            $table->boolean('triage_met')->nullable();
            $table->unsignedInteger('solution_minutes')->nullable(); // cópia do prazo aplicado
            $table->timestamp('solution_due_at')->nullable()->index(); // nulo enquanto o relógio está parado
            $table->date('agreed_date')->nullable(); // melhoria: data combinada, sem SLA
            $table->boolean('sla_breached')->default(false);
            $table->boolean('sla_met')->nullable(); // definido na entrega
            $table->unsignedTinyInteger('sla_alert')->default(0); // último aviso enviado: 0, 75 ou 100
            $table->date('hold_review_on')->nullable();

            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable()->index();
            $table->unsignedSmallInteger('reopen_count')->default(0);
            $table->unsignedSmallInteger('rework_count')->default(0);
            $table->foreignId('rejection_reason_id')->nullable()->constrained();
            $table->foreignId('duplicate_of_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'priority_weight']);
            $table->index(['assignee_id', 'status']);
            $table->index(['requester_id', 'status']);
            $table->index(['team_id', 'status']);
            $table->index('created_at');
            $table->fullText(['title', 'description']);
        });

        Schema::create('ticket_assignees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained();
            $table->unsignedTinyInteger('share'); // a soma por chamado é sempre 100
            $table->unique(['ticket_id', 'user_id']);
        });

        Schema::create('ticket_watchers', function (Blueprint $table) {
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['ticket_id', 'user_id']);
        });

        // Um trecho por situação. Base do SLA e do "tempo por situação".
        Schema::create('ticket_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->string('status', 20);
            $table->boolean('running'); // conta no prazo de solução
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('minutes')->nullable(); // úteis
            $table->index(['ticket_id', 'ended_at']);
        });

        Schema::create('ticket_comments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained();
            $table->text('body');
            $table->boolean('internal')->default(false);
            $table->timestamps();
        });

        Schema::create('ticket_attachments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignId('comment_id')->nullable()->constrained('ticket_comments')->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained();
            $table->string('path');
            $table->string('name');
            $table->string('mime', 120);
            $table->unsignedInteger('size');
            $table->boolean('internal')->default(false);
            $table->timestamps();
        });

        Schema::create('ticket_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained();
            $table->string('type', 40);
            $table->string('text');
            $table->text('reason')->nullable();
            $table->json('data')->nullable();
            $table->boolean('internal')->default(false);
            $table->timestamp('created_at');
            $table->index(['ticket_id', 'created_at']);
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('title', 160);
            $table->foreignId('category_id')->constrained();
            $table->foreignId('subcategory_id')->nullable()->constrained('categories');
            $table->text('problem');
            $table->text('cause')->nullable();
            $table->text('solution');
            $table->text('prevention')->nullable();
            $table->string('visibility', 10)->default('team');
            $table->string('status', 10)->default('draft');
            $table->foreignUuid('author_id')->constrained('users');
            $table->foreignUuid('reviewer_id')->nullable()->constrained('users');
            $table->timestamp('published_at')->nullable();
            $table->date('review_on')->nullable();
            $table->timestamps();
            $table->index(['status', 'visibility']);
            $table->fullText(['title', 'problem', 'solution']);
        });

        Schema::create('article_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained();
            $table->json('data');
            $table->timestamp('created_at');
        });

        Schema::create('article_ticket', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'ticket_id']);
        });

        Schema::create('article_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->boolean('helpful');
            $table->timestamps();
            $table->unique(['article_id', 'user_id']);
        });

        // Uma por entrega: chamado reaberto e resolvido de novo guarda as duas.
        Schema::create('ticket_resolutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained();
            $table->foreignId('root_cause_id')->constrained();
            $table->text('cause');
            $table->text('solution');
            $table->text('prevention')->nullable();
            $table->foreignId('article_id')->nullable()->constrained()->nullOnDelete(); // artigo que ajudou a resolver
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['ticket_resolutions', 'article_feedback', 'article_ticket', 'article_versions', 'articles', 'ticket_events', 'ticket_attachments',
            'ticket_comments', 'ticket_periods', 'ticket_watchers', 'ticket_assignees', 'tickets', 'ticket_counters'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
