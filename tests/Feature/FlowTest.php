<?php

use App\Enums\{Nature, Priority, TicketStatus};
use App\Models\{Article, Difficulty, RejectionReason, Setting, TicketEvent};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

it('percorre o ciclo inteiro e registra cada passo', function () {
    $requester = person();
    $manager   = person(['manager']);
    $dev       = person(['agent']);
    $ticket    = triaged($manager, [$dev->id => 100], requester: $requester);

    expect($ticket->code)->toBe('SD-26-00001');
    flow()->start($ticket, $dev);
    $article = flow()->resolve($ticket, $dev, solution(), draftArticle: true);
    expect($article)->toBeInstanceOf(Article::class)->and($article->status)->toBe('draft')->and($article->visibility)->toBe('team');

    flow()->accept($ticket, $requester);
    expect($ticket->status)->toBe(TicketStatus::Done)
        ->and($ticket->events()->orderBy('id')->pluck('type')->all())->toBe(['opened', 'triaged', 'difficulty', 'assigned', 'started', 'resolved', 'closed'])
        ->and($ticket->periods()->whereNull('ended_at')->count())->toBe(0);
});

it('não deixa solicitante nem desenvolvedor gerir a fila', function () {
    $manager   = person(['manager']);
    $dev       = person(['agent']);
    $requester = person();
    $ticket    = triaged($manager, [$dev->id => 100], requester: $requester);

    foreach ([$requester, $dev] as $user) {
        expect(fn () => flow()->changePriority($ticket, $user, Priority::Critical, 'quero antes'))->toThrow(AuthorizationException::class);
        expect(fn () => flow()->reject($ticket, $user, RejectionReason::first(), 'não quero'))->toThrow(AuthorizationException::class);
    }

    expect(fn () => flow()->start($ticket, person(['agent'])))->toThrow(AuthorizationException::class);
});

it('separa as regiões', function () {
    $ticket = openTicket();
    $other  = person(['manager'], ['ES']);

    expect($other->can('view', $ticket))->toBeFalse()
        ->and(App\Models\Ticket::visibleTo($other)->count())->toBe(0)
        ->and(fn () => flow()->triage($ticket, $other, Nature::Fix, Priority::Low, Difficulty::first()))->toThrow(AuthorizationException::class)
        ->and(fn () => triaged(person(['manager']), [person(['agent'], ['ES'])->id => 100]))->toThrow(ValidationException::class);
});

it('assume da fila só quando permitido, livre e da sua equipe', function () {
    $manager = person(['manager']);
    $dev     = person(['agent']);
    $ticket  = triaged($manager);
    $infra   = person(['agent']);
    $infra->teams()->attach(App\Models\Team::firstWhere('name', 'Infraestrutura'));
    expect(fn () => flow()->claim($ticket, $infra))->toThrow(AuthorizationException::class);

    $dev->teams()->attach($ticket->team_id);
    flow()->claim($ticket, $dev);

    expect($ticket->status)->toBe(TicketStatus::InProgress)->and($ticket->assignee_id)->toBe($dev->id)
        ->and(fn () => flow()->claim($ticket, person(['agent'])))->toThrow(AuthorizationException::class);

    Setting::create(['key' => 'self_assign', 'value' => false]);
    Illuminate\Support\Once::flush();
    $second = triaged($manager);
    expect(fn () => flow()->claim($second, $dev))->toThrow(AuthorizationException::class);
});

it('exige que a participação some 100%', function () {
    $manager = person(['manager']);
    [$a, $b] = [person(['agent']), person(['agent'])];

    expect(fn () => triaged($manager, [$a->id => 70, $b->id => 20]))->toThrow(ValidationException::class);
    expect(triaged($manager, [$a->id => 30, $b->id => 70])->assignee_id)->toBe($b->id);
});

it('rejeita duplicado e faz o solicitante acompanhar o original', function () {
    $manager  = person(['manager']);
    $original = triaged($manager);
    $copy     = openTicket($requester = person());

    flow()->reject($copy, $manager, RejectionReason::firstWhere('name', 'Duplicado'), 'Mesmo erro', $original);
    expect($copy->status)->toBe(TicketStatus::Rejected)->and($requester->can('view', $original))->toBeTrue()
        ->and($requester->can('viewInternal', $original))->toBeFalse();
});

it('conta retrabalho só quando a solução falhou, e limita o prazo de reabertura', function () {
    $requester = person();
    $manager   = person(['manager']);
    $dev       = person(['agent']);
    $ticket    = triaged($manager, [$dev->id => 100], requester: $requester);
    flow()->start($ticket, $dev);

    flow()->resolve($ticket, $dev, solution());
    flow()->reopen($ticket, $requester, 'Queria mais uma coluna', failed: false);
    flow()->resolve($ticket, $dev, solution());
    flow()->reopen($ticket, $requester, 'Continua dando erro', failed: true);
    expect($ticket->reopen_count)->toBe(2)->and($ticket->rework_count)->toBe(1)->and($ticket->resolutions()->count())->toBe(2);

    flow()->resolve($ticket, $dev, solution());
    flow()->accept($ticket, $requester);
    Carbon::setTestNow('2027-01-20 09:00');
    expect($requester->can('reopen', $ticket))->toBeFalse();
});

it('ordena a fila sem mexer no prazo', function () {
    $manager     = person(['manager']);
    [$a, $b, $c] = [triaged($manager), triaged($manager), triaged($manager)];
    $due         = $c->solution_due_at;

    flow()->placeBefore($c, $manager, $a->id);
    expect(App\Models\Ticket::orderBy('queue_position')->pluck('id')->all())->toBe([$c->id, $a->id, $b->id])
        ->and($c->solution_due_at->equalTo($due))->toBeTrue();

    flow()->placeBefore($c, $manager, null);
    expect(App\Models\Ticket::orderBy('queue_position')->pluck('id')->all())->toBe([$a->id, $b->id, $c->id]);
});

it('não vaza nota interna no aviso nem a mostra ao solicitante', function () {
    $requester = person();
    $manager   = person(['manager']);
    $dev       = person(['agent']);
    $ticket    = triaged($manager, [$dev->id => 100], requester: $requester);
    $before    = $requester->notifications()->count();

    desk()->comment($ticket, $manager, 'senha do banco mudou', internal: true);
    expect($requester->notifications()->count())->toBe($before)
        ->and($dev->notifications()->get()->pluck('data.message')->implode(' '))->not->toContain('senha')
        ->and(fn () => desk()->comment($ticket, $requester, 'teste', internal: true))->toThrow(AuthorizationException::class);
});

it('mantém o histórico imutável', function () {
    openTicket();
    expect(fn () => TicketEvent::first()->update(['text' => 'outro']))->toThrow(LogicException::class)
        ->and(fn () => TicketEvent::first()->delete())->toThrow(LogicException::class);
});
