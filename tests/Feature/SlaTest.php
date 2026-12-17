<?php

use App\Enums\{Nature, Priority, TicketStatus};
use App\Services\Sla\WorkCalendar;
use Illuminate\Support\Carbon;

$at = fn (string $time) => Carbon::setTestNow("2026-12-{$time}:00");

it('conta só a jornada, pulando almoço, noite, fim de semana e feriado', function () {
    $calendar = WorkCalendar::for('SP');

    // sexta 11/12 às 16h + 3 h úteis = segunda 14/12 às 10h
    expect($calendar->add(Carbon::parse('2026-12-11 16:00'), 180)->format('d H:i'))->toBe('14 10:00')
        ->and($calendar->add(Carbon::parse('2026-12-07 11:00'), 120)->format('d H:i'))->toBe('07 14:00')
        // véspera de Natal (quinta) 16h + 2 h: pula sexta 25 (feriado) e o fim de semana
        ->and($calendar->add(Carbon::parse('2026-12-24 16:00'), 120)->format('d H:i'))->toBe('28 09:00')
        ->and($calendar->between(Carbon::parse('2026-12-11 16:00'), Carbon::parse('2026-12-14 10:00')))->toBe(180)
        ->and($calendar->between(Carbon::parse('2026-12-12 09:00'), Carbon::parse('2026-12-13 18:00')))->toBe(0);
});

it('termina o prazo no fim do expediente, não no começo do dia seguinte', function () {
    expect(WorkCalendar::for('SP')->add(Carbon::parse('2026-12-07 08:00'), 480)->format('d H:i'))->toBe('07 17:00');
});

it('para o relógio enquanto espera o solicitante e devolve o tempo que faltava', function () use ($at) {
    $manager = person(['manager']);
    $dev     = person(['agent']);
    $ticket  = triaged($manager, [$dev->id => 100]); // correção alta: 2 dias = 960 min, desde seg 08h

    expect($ticket->solution_due_at->format('d H:i'))->toBe('08 17:00');

    $at('07 10:00');
    flow()->start($ticket, $dev);
    flow()->askRequester($ticket, $dev, 'Qual nota?');
    expect($ticket->status)->toBe(TicketStatus::Waiting)->and($ticket->solution_due_at)->toBeNull();

    $at('09 10:00'); // dois dias parado
    expect($ticket->isLate())->toBeFalse();
    flow()->requesterAnswered($ticket, $ticket->requester);

    // gastou 2 h; faltam 14 h a partir de quarta 10h: 6 h na quarta + 8 h na quinta
    expect($ticket->status)->toBe(TicketStatus::InProgress)->and($ticket->solution_due_at->format('d H:i'))->toBe('10 17:00');
});

it('recalcula o prazo desde a triagem ao mudar a prioridade', function () use ($at) {
    $manager = person(['manager']);
    $ticket  = triaged($manager, [], Priority::Low);

    $at('08 08:00'); // já gastou 1 dia inteiro
    flow()->changePriority($ticket, $manager, Priority::High, 'Virou gargalo');
    expect($ticket->solution_due_at->format('d H:i'))->toBe('08 17:00')->and($ticket->isLate())->toBeFalse();

    flow()->changePriority($ticket, $manager, Priority::Critical, 'Parou tudo');
    $at('08 09:00');
    expect($ticket->fresh()->isLate())->toBeTrue();
});

it('grava se a entrega cumpriu o prazo', function () use ($at) {
    $manager = person(['manager']);
    $dev     = person(['agent']);

    $good = triaged($manager, [$dev->id => 100]);
    $bad  = triaged($manager, [$dev->id => 100]);
    flow()->start($good, $dev);
    flow()->start($bad, $dev);

    $at('08 16:59');
    flow()->resolve($good, $dev, solution());
    $at('09 09:00');
    flow()->resolve($bad, $dev, solution());

    expect($good->sla_met)->toBeTrue()->and($bad->sla_met)->toBeFalse();
});

it('usa a data combinada na melhoria, sem indicador de SLA', function () {
    $manager = person(['manager']);
    $dev     = person(['agent']);
    $ticket  = triaged($manager, [$dev->id => 100], nature: Nature::Improvement);

    expect($ticket->solution_due_at->format('Y-m-d H:i'))->toBe('2026-12-18 17:00')->and($ticket->solution_minutes)->toBeNull();

    flow()->start($ticket, $dev);
    flow()->resolve($ticket, $dev, solution());
    expect($ticket->sla_met)->toBeNull();
});

it('empurra o prazo de triagem quando falta informação antes dela', function () use ($at) {
    $manager = person(['manager']);
    $ticket  = openTicket(); // média: 1 dia para triar = seg 17h
    $at('07 09:00');
    flow()->askRequester($ticket, $manager, 'Qual tela?');
    $at('08 09:00');
    flow()->requesterAnswered($ticket, $ticket->requester);

    expect($ticket->status)->toBe(TicketStatus::New)->and($ticket->triage_due_at->format('d H:i'))->toBe('08 17:00');
});

it('avisa uma vez em 75% e uma em 100%, e encerra validação sem resposta', function () use ($at) {
    $manager = person(['manager']);
    $dev     = person(['agent']);
    $ticket  = triaged($manager, [$dev->id => 100]);
    flow()->start($ticket, $dev);
    $count = fn (string $title) => $dev->notifications()->where('data->title', $title)->count();

    $at('08 13:30');
    $this->artisan('desk:rotina');
    $this->artisan('desk:rotina');
    expect($count('Prazo chegando ao fim'))->toBe(1)->and($count('Prazo vencido'))->toBe(0);

    $at('09 08:30');
    $this->artisan('desk:rotina');
    $this->artisan('desk:rotina');
    expect($count('Prazo vencido'))->toBe(1);

    flow()->resolve($ticket->refresh(), $dev, solution());
    $at('16 08:00');
    $this->artisan('desk:rotina');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Validation);
    $at('16 08:31');
    $this->artisan('desk:rotina');
    expect($ticket->fresh()->status)->toBe(TicketStatus::Done);
});
