<?php

use App\Enums\{Nature, Priority};
use App\Models\{Category, Difficulty, RootCause, Ticket, User};
use App\Services\Tickets\{TicketDesk, TicketFlow};
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)
    ->beforeEach(function () {
        Carbon::setTestNow('2026-12-07 08:00:00'); // segunda-feira, começo da jornada
        $this->seed(CatalogSeeder::class);
    })->in('Feature');

function person(array $roles = ['requester'], array $regions = ['SP'], ?string $email = null): User
{
    static $n = 0;
    $n++;

    return User::create(['name' => "Pessoa {$n}", 'email' => $email ?? "pessoa{$n}@example.com", 'roles' => $roles, 'regions' => $regions, 'active' => true]);
}

function desk(): TicketDesk
{
    return app(TicketDesk::class);
}

function flow(): TicketFlow
{
    return app(TicketFlow::class);
}

function openTicket(?User $requester = null, array $data = []): Ticket
{
    return desk()->open($requester ?? person(), $data + [
        'title'       => 'Relatório não abre', 'description' => 'Ao clicar em exportar aparece erro.', 'region' => 'SP', 'impact' => 'workaround',
        'category_id' => category('SICODE')->id, 'subcategory_id' => category('SICODE/Bug')->id,
    ]);
}

/** Item do catálogo inicial pelo caminho: "SICODE/Bug/Lentidão". */
function category(string $path): Category
{
    $node = null;

    foreach (explode('/', $path) as $name) {
        $node = Category::where('parent_id', $node?->id)->where('name', $name)->firstOrFail();
    }

    return $node;
}

/** Chamado já triado. @param array<string, int> $team */
function triaged(User $manager, array $team = [], Priority $priority = Priority::High, Nature $nature = Nature::Fix, int $points = 2, ?User $requester = null): Ticket
{
    $ticket = openTicket($requester);
    flow()->triage($ticket, $manager, $nature, $priority, Difficulty::firstWhere('points', $points), $team, $nature === Nature::Improvement ? '2026-12-18' : null);

    return $ticket;
}

function solution(): array
{
    return ['root_cause_id' => RootCause::first()->id, 'cause' => 'Índice ausente', 'solution' => 'Criado o índice', 'prevention' => null];
}
