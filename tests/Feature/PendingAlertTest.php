<?php

use App\Models\PendingAlertState;
use App\Services\PendingAlert\{PendingAlertService, PendingItem};
use App\Services\Sla\WorkCalendar;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class));

function pendingOf($user): array
{
    return app(PendingAlertService::class)->itemsFor($user)->map(fn (PendingItem $i) => [$i->kind, $i->when()])->all();
}

it('mostra a triagem ao gestor e o chamado ao atendente, cada um pelo prazo do chamado', function () {
    $manager = person(['manager']);
    $agent   = person(['agent']);
    $ticket  = openTicket();

    expect(pendingOf($manager))->toBe([['triage', 'Vence hoje']])->and(pendingOf($agent))->toBe([]);

    flow()->triage($ticket, $manager, \App\Enums\Nature::Fix, \App\Enums\Priority::Critical, \App\Models\Difficulty::first(), [$agent->id => 100]);
    expect(pendingOf($manager))->toBe([])->and(pendingOf($agent)[0][0])->toBe('solve');

    $this->travelTo(now()->addWeekdays(3));
    expect(pendingOf($agent)[0][1])->toStartWith('Venceu há');
});

it('conta o prazo em dias úteis da unidade', function () {
    $calendar = new WorkCalendar(\App\Models\Calendar::DEFAULT_WEEK);
    $friday   = CarbonImmutable::parse('2026-12-11 10:00');

    expect(PendingAlertService::daysUntil($friday->addDays(3)->setTime(18, 0), $friday, $calendar))->toBe(1)   // segunda = próximo dia útil
        ->and(PendingAlertService::daysUntil($friday->setTime(9, 0), $friday, $calendar))->toBe(-1)
        ->and(PendingAlertService::daysUntil($friday->setTime(17, 0), $friday, $calendar))->toBe(0)
        ->and(PendingAlertService::daysUntil($friday->subDays(4), $friday, $calendar))->toBe(-4);
});

it('abre até a pessoa confirmar, volta no dia seguinte e espera 30 minutos depois de abrir uma pendência', function () {
    $this->actingAs($manager = person(['manager']));
    openTicket();

    $this->get(route('pending_alert.show'))->assertOk()->assertSee('data-tour-modal="pendencias"', false)->assertSee('Confirmar, estou ciente');

    $this->postJson(route('pending_alert.store'), ['action' => 'snooze'])->assertNoContent();
    $this->get(route('pending_alert.show'))->assertNoContent();
    $this->travel(31)->minutes();
    $this->get(route('pending_alert.show'))->assertOk();

    $this->postJson(route('pending_alert.store'), ['action' => 'confirm'])->assertNoContent();
    expect(PendingAlertState::sole()->confirmed_on->isToday())->toBeTrue();
    $this->get(route('pending_alert.show'))->assertNoContent();
    $this->get(route('home'))->assertDontSee('data-pending-alert', false);

    $this->travelTo(now()->addDay());
    $this->get(route('pending_alert.show'))->assertOk();
    $this->postJson(route('pending_alert.store'), ['action' => 'outra'])->assertUnprocessable();
});

it('nada vencendo: não abre; visão de outro usuário: não abre nem grava', function () {
    $this->actingAs(person(['requester']));
    $this->get(route('pending_alert.show'))->assertNoContent();

    session(['impersonate' => 'x']);
    app(PendingAlertService::class)->confirm(auth()->user());
    expect(PendingAlertState::count())->toBe(0)->and(app(PendingAlertService::class)->shouldAsk(auth()->user()))->toBeFalse();
});
