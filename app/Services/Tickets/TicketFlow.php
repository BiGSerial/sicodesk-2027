<?php

namespace App\Services\Tickets;

use App\Enums\{Nature, Priority, Role, TicketStatus};
use App\Models\{Article, Difficulty, RejectionReason, Team, Ticket, User};
use App\Services\Knowledge\ArticleService;
use App\Services\Sla\{SlaClock, WorkCalendar};
use Carbon\{Carbon, CarbonInterface};
use Illuminate\Support\Facades\{DB, Gate};
use Illuminate\Validation\ValidationException;

/**
 * Tudo que muda o rumo do chamado. Cada método confere a permissão com o registro travado, grava, registra o histórico
 * e avisa as pessoas na mesma transação. Telas e ações em massa usam estes métodos, nunca o modelo direto.
 */
final class TicketFlow
{
    public function __construct(
        private readonly SlaClock $clock,
        private readonly TicketDesk $desk,
        private readonly TicketNotifier $notifier,
        private readonly ArticleService $articles,
    ) {
    }

    /** @param array<string, int> $team usuário => participação (soma 100); vazio = fica na fila sem responsável */
    /**
     * @param array<string, int>                                                                           $team           usuário => participação (soma 100); vazio = fica na fila sem responsável
     * @param array{category_id?: mixed, subcategory_id?: mixed, topic_id?: mixed, team_id?: mixed}|null $classification nulo = mantém o que o solicitante escolheu
     */
    public function triage(Ticket $ticket, User $actor, Nature $nature, Priority $priority, Difficulty $difficulty, array $team = [], ?string $agreedDate = null, ?array $classification = null): void
    {
        $this->run($ticket, $actor, 'triage', function (Ticket $ticket, CarbonInterface $now) use ($actor, $nature, $priority, $difficulty, $team, $agreedDate, $classification) {
            $this->requireAgreedDate($nature, $agreedDate);

            if ($classification !== null) {
                $this->applyClassification($ticket, $actor, $classification);
            }

            $ticket->fill([
                'nature'         => $nature,
                'priority'       => $priority,
                'difficulty_id'  => $difficulty->id,
                'points'         => $difficulty->points,
                'agreed_date'    => $nature === Nature::Improvement ? $agreedDate : null,
                'triaged_at'     => $now,
                'triage_met'     => $now <= $ticket->triage_due_at,
                'queue_position' => (int) Ticket::max('queue_position') + 1,
            ]);
            $this->clock->move($ticket, TicketStatus::Queued, $now);
            $this->clock->apply($ticket, $now);

            $this->desk->event($ticket, $actor, 'triaged', "Triado como {$nature->label()}, prioridade {$priority->label()}");
            $this->desk->event($ticket, $actor, 'difficulty', "Dificuldade: {$difficulty->name} ({$difficulty->points} pt)", internal: true);

            if ($team !== []) {
                $this->setTeam($ticket, $actor, $team);
            }

            $this->notifier->requester($ticket, $actor, 'Chamado aceito', "Prioridade {$priority->label()}. " . ($team ? 'Já tem responsável.' : 'Está na fila de atendimento.'));
        });
    }

    /**
     * Corrige a categoria ou a equipe que executa. Depois da triagem, exige o motivo.
     *
     * @param array{category_id?: mixed, subcategory_id?: mixed, topic_id?: mixed, team_id?: mixed} $classification
     */
    public function classify(Ticket $ticket, User $actor, array $classification, string $reason): void
    {
        $this->run($ticket, $actor, 'classify', function (Ticket $ticket) use ($actor, $classification, $reason) {
            $this->requireReason($reason);

            if (!$this->applyClassification($ticket, $actor, $classification, $reason)) {
                throw ValidationException::withMessages(['category_id' => 'Nada mudou na classificação.']);
            }
        });
    }

    /** @param array<string, int> $team */
    public function assign(Ticket $ticket, User $actor, array $team): void
    {
        $this->run($ticket, $actor, 'assign', fn (Ticket $ticket) => $this->setTeam($ticket, $actor, $team));
    }

    /** Volta para a fila sem responsável. */
    public function unassign(Ticket $ticket, User $actor, string $reason): void
    {
        $this->run($ticket, $actor, 'assign', function (Ticket $ticket, CarbonInterface $now) use ($actor, $reason) {
            $this->requireReason($reason);
            $this->notifier->team($ticket, $actor, 'Chamado devolvido à fila', $reason);

            if ($ticket->status === TicketStatus::InProgress) {
                $this->clock->move($ticket, TicketStatus::Queued, $now);
            }

            $ticket->assignee_id = null;
            $ticket->assignees()->detach();
            $this->desk->event($ticket, $actor, 'assigned', 'Devolvido à fila', $reason, internal: true);
        });
    }

    public function claim(Ticket $ticket, User $actor): void
    {
        $this->run($ticket, $actor, 'claim', function (Ticket $ticket, CarbonInterface $now) use ($actor) {
            $this->setTeam($ticket, $actor, [$actor->id => 100]);
            $this->begin($ticket, $actor, $now);
        });
    }

    public function start(Ticket $ticket, User $actor): void
    {
        $this->run($ticket, $actor, 'start', fn (Ticket $ticket, CarbonInterface $now) => $this->begin($ticket, $actor, $now));
    }

    public function changePriority(Ticket $ticket, User $actor, Priority $priority, string $reason): void
    {
        $this->run($ticket, $actor, 'prioritize', function (Ticket $ticket, CarbonInterface $now) use ($actor, $priority, $reason) {
            $this->requireReason($reason);
            $from = $ticket->priority;

            if ($from === $priority) {
                throw ValidationException::withMessages(['priority' => 'O chamado já está com essa prioridade.']);
            }

            $before           = $ticket->solution_due_at;
            $ticket->priority = $priority;
            $this->clock->apply($ticket, $now);

            $up = $priority->weight() > $from->weight();
            $this->desk->event($ticket, $actor, 'priority', ($up ? 'Prioridade subiu' : 'Prioridade baixou') . " de {$from->label()} para {$priority->label()}", $reason, [
                'due_before' => $before?->toIso8601String(),
                'due_after'  => $ticket->solution_due_at?->toIso8601String(),
            ]);
            $this->notifier->everyone($ticket, $actor, 'Prioridade alterada', "Agora é {$priority->label()}. Motivo: {$reason}");
        });
    }

    public function changeAgreedDate(Ticket $ticket, User $actor, string $date, string $reason): void
    {
        $this->run($ticket, $actor, 'prioritize', function (Ticket $ticket, CarbonInterface $now) use ($actor, $date, $reason) {
            $this->requireReason($reason);
            $this->requireAgreedDate($ticket->nature, $date);

            if ($ticket->nature !== Nature::Improvement) {
                throw ValidationException::withMessages(['agreed_date' => 'Só melhoria tem data combinada.']);
            }

            $ticket->agreed_date = $date;
            $ticket->sla_alert   = 0;
            $this->clock->refresh($ticket, $now);
            $this->desk->event($ticket, $actor, 'priority', 'Data combinada: ' . $ticket->agreed_date->format('d/m/Y'), $reason);
            $this->notifier->everyone($ticket, $actor, 'Nova data combinada', $ticket->agreed_date->format('d/m/Y') . ". Motivo: {$reason}");
        });
    }

    public function changeDifficulty(Ticket $ticket, User $actor, Difficulty $difficulty, string $reason): void
    {
        $this->run($ticket, $actor, 'changeDifficulty', function (Ticket $ticket) use ($actor, $difficulty, $reason) {
            $this->requireReason($reason);
            $from = $ticket->points;
            $ticket->fill(['difficulty_id' => $difficulty->id, 'points' => $difficulty->points]);
            $this->desk->event($ticket, $actor, 'difficulty', "Dificuldade: {$difficulty->name} ({$from} para {$difficulty->points} pt)", $reason, internal: true);
        });
    }

    /** Põe o chamado antes de outro na fila; sem outro, vai para o fim. Não muda prazo. */
    public function placeBefore(Ticket $ticket, User $actor, ?int $beforeId): void
    {
        $this->run($ticket, $actor, 'prioritize', function (Ticket $ticket) use ($beforeId) {
            $ids   = Ticket::open()->whereNotNull('queue_position')->whereKeyNot($ticket->id)->orderBy('queue_position')->orderBy('id')->lockForUpdate()->pluck('id');
            $index = $beforeId === null ? false : $ids->search($beforeId);
            $ids->splice($index === false ? $ids->count() : $index, 0, [$ticket->id]);

            foreach ($ids->values() as $position => $id) {
                Ticket::whereKey($id)->toBase()->update(['queue_position' => $position + 1]);
            }

            $ticket->queue_position = $ids->search($ticket->id) + 1;
        });
    }

    public function moveToTop(Ticket $ticket, User $actor): void
    {
        $this->placeBefore($ticket, $actor, Ticket::open()->whereNotNull('queue_position')->whereKeyNot($ticket->id)->orderBy('queue_position')->value('id'));
        $this->desk->event($ticket, $actor, 'queue', 'Levado ao topo da fila', internal: true);
    }

    public function reject(Ticket $ticket, User $actor, RejectionReason $reason, string $explanation, ?Ticket $original = null): void
    {
        $this->run($ticket, $actor, 'reject', function (Ticket $ticket, CarbonInterface $now) use ($actor, $reason, $explanation, $original) {
            $this->requireReason($explanation);

            if ($original) {
                Gate::forUser($actor)->authorize('manage', $original);

                if ($original->is($ticket) || $original->duplicate_of_id !== null) {
                    throw ValidationException::withMessages(['duplicate' => 'Informe o chamado original, que não seja este nem outro duplicado.']);
                }

                $original->watchers()->syncWithoutDetaching([$ticket->requester_id]);
            }

            $ticket->fill(['rejection_reason_id' => $reason->id, 'duplicate_of_id' => $original?->id, 'closed_at' => $now, 'queue_position' => null]);
            $this->clock->move($ticket, TicketStatus::Rejected, $now);

            $text = 'Rejeitado: ' . $reason->name . ($original ? " (ver {$original->code})" : '');
            $this->desk->event($ticket, $actor, 'rejected', $text, $explanation);
            $this->notifier->everyone($ticket, $actor, $text, $explanation);
        });
    }

    public function hold(Ticket $ticket, User $actor, string $reason, string $reviewOn): void
    {
        $this->run($ticket, $actor, 'hold', function (Ticket $ticket, CarbonInterface $now) use ($actor, $reason, $reviewOn) {
            $this->requireReason($reason);
            $ticket->hold_review_on = $reviewOn;
            $this->clock->move($ticket, TicketStatus::OnHold, $now);
            $date = Carbon::parse($reviewOn)->format('d/m/Y');
            $this->desk->event($ticket, $actor, 'hold', "Colocado em espera, revisão em {$date}", $reason);
            $this->notifier->everyone($ticket, $actor, 'Chamado em espera', "{$reason} Revisão em {$date}.");
        });
    }

    public function release(Ticket $ticket, User $actor): void
    {
        $this->run($ticket, $actor, 'release', function (Ticket $ticket, CarbonInterface $now) use ($actor) {
            $ticket->hold_review_on = null;
            $this->back($ticket, $now);
            $this->desk->event($ticket, $actor, 'resumed', 'Saiu da espera');
            $this->notifier->everyone($ticket, $actor, 'Chamado retomado', 'O atendimento volta a andar.');
        });
    }

    public function askRequester(Ticket $ticket, User $actor, string $question): void
    {
        $this->run($ticket, $actor, 'askRequester', function (Ticket $ticket, CarbonInterface $now) use ($actor, $question) {
            $this->requireReason($question, 'Escreva o que você precisa saber.');
            $ticket->comments()->create(['user_id' => $actor->id, 'body' => trim($question)]);
            $this->clock->move($ticket, TicketStatus::Waiting, $now);
            $this->desk->event($ticket, $actor, 'waiting', 'Pediu informação ao solicitante');
            $this->notifier->requester($ticket, $actor, 'Precisamos da sua resposta', $question);
        });
    }

    /** Resposta de quem abriu: o chamado volta sozinho para onde estava. */
    public function requesterAnswered(Ticket $ticket, User $actor): void
    {
        if ($ticket->status === TicketStatus::Waiting && $ticket->requester_id === $actor->id) {
            $this->run($ticket, $actor, 'comment', function (Ticket $ticket, CarbonInterface $now) use ($actor) {
                if ($ticket->status === TicketStatus::Waiting) {
                    $this->back($ticket, $now);
                    $this->desk->event($ticket, $actor, 'resumed', 'Solicitante respondeu');
                }
            });
        }
    }

    public function resume(Ticket $ticket, User $actor): void
    {
        $this->run($ticket, $actor, 'resume', function (Ticket $ticket, CarbonInterface $now) use ($actor) {
            $this->back($ticket, $now);
            $this->desk->event($ticket, $actor, 'resumed', 'Retomado sem esperar a resposta');
        });
    }

    /** @param array{root_cause_id: int, cause: string, solution: string, prevention?: ?string, article_id?: ?int} $data */
    public function resolve(Ticket $ticket, User $actor, array $data, bool $draftArticle = false): ?Article
    {
        return $this->run($ticket, $actor, 'resolve', function (Ticket $ticket, CarbonInterface $now) use ($actor, $data, $draftArticle) {
            $resolution = $ticket->resolutions()->create($data + ['user_id' => $actor->id]);
            $this->clock->move($ticket, TicketStatus::Validation, $now);
            $ticket->resolved_at = $now;
            $ticket->sla_met     = $ticket->solution_minutes === null ? null : !$ticket->sla_breached;

            $this->desk->event($ticket, $actor, 'resolved', 'Solução entregue para validação');
            $this->notifier->requester($ticket, $actor, 'Solução pronta: confira', 'Confirme se funcionou ou reabra dizendo o que ainda falha.');

            return $draftArticle ? $this->articles->draftFrom($ticket, $resolution, $actor) : null;
        });
    }

    public function accept(Ticket $ticket, User $actor): void
    {
        $this->run($ticket, $actor, 'accept', function (Ticket $ticket, CarbonInterface $now) use ($actor) {
            $this->close($ticket, $now);
            $this->desk->event($ticket, $actor, 'closed', $actor->id === $ticket->requester_id ? 'Solicitante confirmou a solução' : 'Validado pelo gestor');
            $this->notifier->everyone($ticket, $actor, 'Chamado concluído', 'A solução foi confirmada.');
        });
    }

    /** Encerramento por falta de resposta, feito pela agenda. */
    public function autoClose(Ticket $ticket): void
    {
        $this->run($ticket, null, null, function (Ticket $ticket, CarbonInterface $now) {
            if ($ticket->status !== TicketStatus::Validation) {
                return;
            }

            $this->close($ticket, $now);
            $this->desk->event($ticket, null, 'closed', 'Concluído automaticamente: sem resposta no prazo de validação');
            $this->notifier->everyone($ticket, null, 'Chamado concluído', 'Encerrado por falta de resposta. Ainda dá para reabrir por alguns dias.');
        });
    }

    /** @param bool $failed a solução não funcionou (conta como retrabalho); falso = pedido novo sobre o mesmo assunto */
    public function reopen(Ticket $ticket, User $actor, string $reason, bool $failed): void
    {
        $this->run($ticket, $actor, 'reopen', function (Ticket $ticket, CarbonInterface $now) use ($actor, $reason, $failed) {
            $this->requireReason($reason, 'Conte o que ainda falha.');
            $ticket->reopen_count++;
            $ticket->rework_count += $failed ? 1 : 0;
            $ticket->fill(['resolved_at' => null, 'closed_at' => null, 'sla_met' => null, 'sla_alert' => 0]);
            $ticket->queue_position ??= (int) Ticket::max('queue_position') + 1;
            $this->clock->move($ticket, $ticket->assignee_id ? TicketStatus::InProgress : TicketStatus::Queued, $now);

            $this->desk->event($ticket, $actor, 'reopened', $failed ? 'Reaberto: a solução não funcionou' : 'Reaberto: falta algo a mais', $reason, ['rework' => $failed]);
            $this->notifier->everyone($ticket, $actor, 'Chamado reaberto', $reason);
        });
    }

    /** Correção do gestor quando a reabertura foi marcada como falha (ou não) por engano. */
    public function setRework(Ticket $ticket, User $actor, int $count, string $reason): void
    {
        $this->run($ticket, $actor, 'manage', function (Ticket $ticket) use ($actor, $count, $reason) {
            $this->requireReason($reason);
            $ticket->rework_count = max(0, min($count, $ticket->reopen_count));
            $this->desk->event($ticket, $actor, 'rework', "Retrabalho ajustado para {$ticket->rework_count}", $reason, internal: true);
        });
    }

    public function cancel(Ticket $ticket, User $actor, string $reason): void
    {
        $this->run($ticket, $actor, 'cancel', function (Ticket $ticket, CarbonInterface $now) use ($actor, $reason) {
            $this->requireReason($reason);
            $ticket->fill(['closed_at' => $now, 'queue_position' => null]);
            $this->clock->move($ticket, TicketStatus::Canceled, $now);
            $this->desk->event($ticket, $actor, 'canceled', 'Cancelado pelo solicitante', $reason);
            $this->notifier->team($ticket, $actor, 'Chamado cancelado', $reason);
        });
    }

    /**
     * Trava o registro, confere a permissão sobre o estado travado e grava. O objeto recebido é atualizado no fim.
     *
     * @template T
     * @param \Closure(Ticket, CarbonInterface): T $change
     * @return T
     */
    private function run(Ticket $given, ?User $actor, ?string $ability, \Closure $change): mixed
    {
        $result = DB::transaction(function () use ($given, $actor, $ability, $change) {
            $ticket = Ticket::lockForUpdate()->findOrFail($given->id);

            if ($ability !== null) {
                Gate::forUser($actor)->authorize($ability, $ticket);
            }

            $result = $change($ticket, now());
            $ticket->save();

            return $result;
        });

        $given->unsetRelations()->refresh();

        return $result;
    }

    private function begin(Ticket $ticket, User $actor, CarbonInterface $now): void
    {
        $this->clock->move($ticket, TicketStatus::InProgress, $now);
        $this->desk->event($ticket, $actor, 'started', 'Atendimento iniciado');
        $this->notifier->requester($ticket, $actor, 'Atendimento iniciado', "{$ticket->assignee->name} começou a trabalhar no seu chamado.");
    }

    /** Sai de uma pausa para a situação anterior a ela. */
    private function back(Ticket $ticket, CarbonInterface $now): void
    {
        $paused = [TicketStatus::Waiting, TicketStatus::OnHold];

        $previous = $ticket->periods()->whereNotIn('status', $paused)->latest('id')->first()->status;

        // Chamado parado antes da triagem: o prazo de triagem anda junto com a espera.
        if ($previous === TicketStatus::New) {
            $since    = $ticket->periods()->whereNull('ended_at')->value('started_at');
            $calendar = WorkCalendar::for($ticket->region);

            $ticket->triage_due_at = $calendar->add($ticket->triage_due_at->max($since), $calendar->between(Carbon::parse($since), $now));
        }

        // Ganhou ou perdeu responsável enquanto estava parado.
        if ($previous === TicketStatus::InProgress && $ticket->assignee_id === null) {
            $previous = TicketStatus::Queued;
        }

        $this->clock->move($ticket, $previous, $now);
    }

    private function close(Ticket $ticket, CarbonInterface $now): void
    {
        $ticket->fill(['closed_at' => $now, 'queue_position' => null]);
        $this->clock->move($ticket, TicketStatus::Done, $now);
    }

    /** @param array<string, int> $team */
    private function setTeam(Ticket $ticket, User $actor, array $team): void
    {
        $users = User::withRole(Role::Agent)->inRegion($ticket->region)->whereKey(array_keys($team))->get();

        if ($users->isEmpty() || $users->count() !== count($team)) {
            throw ValidationException::withMessages(['team' => 'Escolha atendentes ativos que atendem esta unidade.']);
        }

        if (array_sum($team) !== 100 || min($team) < 1) {
            throw ValidationException::withMessages(['team' => 'A participação precisa somar 100%.']);
        }

        arsort($team);
        $before = $ticket->assignees()->pluck('users.id')->all();

        $ticket->assignees()->sync(array_map(fn (int $share) => ['share' => $share], $team));
        $ticket->assignee_id = array_key_first($team);
        $ticket->unsetRelations();

        $names = $users->sortByDesc(fn (User $u) => $team[$u->id])
            ->map(fn (User $u) => $u->name . (count($team) > 1 ? " ({$team[$u->id]}%)" : ''))->implode(', ');
        $this->desk->event($ticket, $actor, 'assigned', "Responsável: {$names}");

        foreach ($users->reject(fn (User $u) => in_array($u->id, $before, true) || $u->is($actor)) as $user) {
            $user->notify(new \App\Notifications\TicketNotification($ticket->code, 'Chamado atribuído a você', $ticket->title));
        }
    }

    /** @param array{category_id?: mixed, subcategory_id?: mixed, topic_id?: mixed, team_id?: mixed} $c */
    private function applyClassification(Ticket $ticket, User $actor, array $c, ?string $reason = null): bool
    {
        [$category, $sub, $topic] = TicketDesk::classification($c['category_id'] ?? null, $c['subcategory_id'] ?? null, $c['topic_id'] ?? null);
        $leaf                     = $topic ?? $sub ?? $category;
        $teamId                   = ($c['team_id'] ?? null) ? (int) $c['team_id'] : $leaf->effectiveTeamId();

        if ($teamId && !Team::where('active', true)->whereKey($teamId)->exists()) {
            throw ValidationException::withMessages(['team_id' => 'Escolha uma equipe ativa.']);
        }

        $before = [$ticket->category_id, $ticket->subcategory_id, $ticket->topic_id, $ticket->team_id];
        $ticket->fill(['category_id' => $category->id, 'subcategory_id' => $sub?->id, 'topic_id' => $topic?->id, 'team_id' => $teamId]);

        if ($before === [$ticket->category_id, $ticket->subcategory_id, $ticket->topic_id, $ticket->team_id]) {
            return false;
        }

        $team = $teamId ? Team::find($teamId)->name : 'sem equipe';
        $this->desk->event($ticket, $actor, 'classified', "Classificado em {$leaf->path()} · {$team}", $reason);

        return true;
    }

    private function requireReason(string $reason, string $message = 'Explique o motivo.'): void
    {
        if (mb_strlen(trim($reason)) < 3) {
            throw ValidationException::withMessages(['reason' => $message]);
        }
    }

    private function requireAgreedDate(?Nature $nature, ?string $date): void
    {
        if ($nature === Nature::Improvement && (!$date || $date < now()->toDateString())) {
            throw ValidationException::withMessages(['agreed_date' => 'Melhoria precisa de uma data combinada, de hoje em diante.']);
        }
    }
}
