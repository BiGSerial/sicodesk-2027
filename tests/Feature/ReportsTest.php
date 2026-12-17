<?php

use App\Enums\{Nature, Priority};
use App\Models\{Absence, Setting, Ticket, User};
use App\Services\Reports\{OverviewAnalytics, Period, TeamAnalytics};
use Illuminate\Support\{Carbon, Once};

/** Triado agora e resolvido por $dev depois de $minutes de trabalho, tudo no mesmo dia. */
function finished(User $manager, array $team, int $points, int $minutes): Ticket
{
    $ticket = triaged($manager, $team, Priority::High, Nature::Fix, $points);
    $dev    = User::find(array_key_first($team));
    flow()->start($ticket, $dev);
    Carbon::setTestNow(now()->addMinutes($minutes));
    flow()->resolve($ticket, $dev, solution());
    flow()->accept($ticket, $ticket->requester);

    return $ticket->refresh();
}

beforeEach(function () {
    $this->manager       = person(['manager']);
    [$this->a, $this->b] = [person(['agent']), person(['agent'])];
    $this->period        = fn () => Period::from('2026-12-07', now()->toDateString());
    $this->team          = fn (?User $viewer = null) => collect((new TeamAnalytics($viewer ?? $this->manager, ($this->period)()))->all()['people'])->keyBy('id');
});

test('pontos seguem a dificuldade e a participação', function () {
    finished($this->manager, [$this->a->id => 100], 1, 10);
    finished($this->manager, [$this->a->id => 75, $this->b->id => 25], 8, 60);
    $people = ($this->team)();
    expect($people[$this->a->id]['points'])->toBe(7.0)->and($people[$this->b->id]['points'])->toBe(2.0)
        ->and($people[$this->a->id]['small'])->toBeTrue()->and($people[$this->a->id]['time'])->toBeNull();
});

test('ausência e feriado saem dos dias disponíveis', function () {
    Absence::create(['user_id' => $this->b->id, 'starts_on' => '2026-12-08', 'ends_on' => '2026-12-09', 'reason' => 'Férias']);
    Carbon::setTestNow('2026-12-11 17:00');
    $people = ($this->team)();
    expect($people[$this->a->id]['days'])->toBe(5)->and($people[$this->b->id]['days'])->toBe(3);
});

test('tempo compara com a mediana do mesmo grau e ignora a espera', function () {
    Setting::updateOrCreate(['key' => 'min_sample'], ['value' => 2]);
    Once::flush();
    finished($this->manager, [$this->a->id => 100], 2, 10);
    finished($this->manager, [$this->a->id => 100], 2, 10);
    finished($this->manager, [$this->b->id => 100], 2, 30);
    finished($this->manager, [$this->b->id => 100], 2, 30);
    $people = ($this->team)();
    expect($people[$this->a->id]['time'])->toBe(0.5)->and($people[$this->b->id]['time'])->toBe(1.5);
});

test('retrabalho só conta reabertura por falha', function () {
    $one = finished($this->manager, [$this->a->id => 100], 2, 10);
    $two = finished($this->manager, [$this->a->id => 100], 2, 10);

    foreach ([[$one, true], [$two, false]] as [$ticket, $failed]) {
        flow()->reopen($ticket, $ticket->requester, 'Voltou a acontecer', failed: $failed);
        flow()->resolve($ticket, $this->a, solution());
        flow()->accept($ticket, $ticket->requester);
    }

    $person = ($this->team)()[$this->a->id];
    expect($person['rework'])->toBe(50.0)->and($person['points'])->toBe(4.0);
});

test('desenvolvedor só vê a própria linha', fn () => expect(($this->team)($this->a)->keys()->all())->toBe([$this->a->id]));

test('entrada, saída e saldo fecham com o que está aberto', function () {
    finished($this->manager, [$this->a->id => 100], 2, 10);
    openTicket();
    $rejected = openTicket();
    flow()->reject($rejected, $this->manager, App\Models\RejectionReason::first(), 'Não se aplica');
    $data = (new OverviewAnalytics($this->manager, Period::from(null, null)))->all();
    $last = last($data['weekly']);
    expect($data['summary'])->toMatchArray(['open' => 1, 'opened' => 3, 'done' => 1, 'rejected' => 1, 'points' => 2, 'sla' => 100.0])
        ->and($last)->toMatchArray(['opened' => 3, 'closed' => 2, 'stock' => 1])
        ->and(array_sum(array_column($data['causes'], 'total')))->toBe(1)->and($data['heat']['max'])->toBe(1);
});

test('gestor de uma região não vê números da outra', function () {
    openTicket(person(regions: ['ES']), ['region' => 'ES']);
    $sp = (new OverviewAnalytics($this->manager, Period::from(null, null), ['region' => 'ES']))->all();
    expect($sp['summary']['open'])->toBe(0);
});

test('o painel desce no catálogo pelo clique e compara com o período anterior', function () {
    openTicket();
    openTicket(null, ['subcategory_id' => category('SICODE/Dados')->id]);
    openTicket(null, ['category_id' => category('Infraestrutura')->id, 'subcategory_id' => category('Infraestrutura/Rede e internet')->id]);

    $this->actingAs($this->manager);
    $panel = Livewire\Livewire::test(App\Livewire\Reports\Overview::class)
        ->assertViewHas('level', 'category')
        ->assertViewHas('catalog', fn ($rows) => collect($rows)->pluck('opened', 'name')->all() === ['SICODE' => 2, 'Infraestrutura' => 1])
        ->assertViewHas('previous', fn ($p) => $p['opened'] === 0);

    $panel->call('drill', 'catalog', (string) category('SICODE')->id)
        ->assertSet('filters.category', (string) category('SICODE')->id)
        ->assertViewHas('level', 'subcategory')
        ->assertViewHas('catalog', fn ($rows) => collect($rows)->pluck('opened', 'name')->sort()->all() === ['Bug' => 1, 'Dados' => 1]);

    $panel->call('drill', 'catalog', (string) category('SICODE/Bug')->id)->assertViewHas('level', 'topic')
        ->call('unfilter', 'category')->assertSet('filters', [])->assertViewHas('level', 'category');
});

test('a variação contra o período anterior diz se melhorou', function () {
    expect(App\Livewire\Reports\Overview::delta(12, 10))->toBe(['text' => '▲ 20% vs. anterior', 'good' => true])
        ->and(App\Livewire\Reports\Overview::delta(12, 10, false)['good'])->toBeFalse()
        ->and(App\Livewire\Reports\Overview::delta(85.0, 90.0, true, 'pp')['text'])->toBe('▼ 5 pp vs. anterior')
        ->and(App\Livewire\Reports\Overview::delta(5, 0))->toBeNull();
});
