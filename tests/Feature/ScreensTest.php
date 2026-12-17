<?php

use App\Livewire\{Admin, Knowledge, Management, Reports, Tickets};
use App\Models\{Article, Audit, SlaPolicy, Ticket, TicketAttachment, User};
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

const SCREENS = [
    'all'     => ['home', 'tickets.mine', 'tickets.create', 'knowledge.index'],
    'team'    => ['management.queue', 'management.board', 'knowledge.create'],
    'agent'   => ['work.stack', 'reports.team'],
    'manager' => ['management.triage', 'reports.overview', 'reports.team'],
    'admin'   => ['admin.users', 'admin.catalogs', 'admin.sla', 'admin.calendars', 'admin.absences', 'admin.audits'],
];

test('cada perfil abre só as suas telas, com a massa de demonstração', function () {
    Carbon::setTestNow();
    $this->seed(DemoSeeder::class);
    $every   = array_unique(array_merge(...array_values(SCREENS)));
    $allowed = [
        'Sônia Solicitante'  => SCREENS['all'],
        'Davi Desenvolvedor' => [...SCREENS['all'], ...SCREENS['team'], ...SCREENS['agent']],
        'Gabriela Gestora'   => [...SCREENS['all'], ...SCREENS['team'], ...SCREENS['manager']],
    ];

    foreach ($allowed as $name => $routes) {
        $this->actingAs(User::firstWhere('name', $name));

        foreach ($every as $route) {
            expect([$name, $route, $this->get(route($route))->status()])->toBe([$name, $route, in_array($route, $routes, true) ? 200 : 403]);
        }
    }

    $this->actingAs(User::firstWhere('name', 'Ana Administradora'));

    foreach (SCREENS['admin'] as $route) {
        $this->get(route($route))->assertOk();
    }

    $this->actingAs(User::firstWhere('name', 'Gabriela Gestora'));
    Ticket::all()->each(fn ($t) => $this->get(route('tickets.show', $t))->assertOk());
    Article::all()->each(fn ($a) => $this->get(route('knowledge.show', $a))->assertOk());
    $this->get(route('knowledge.edit', Article::first()))->assertOk();
});

test('visitante vai para a entrada', fn () => $this->get('/')->assertRedirect(route('login')));

test('abrir chamado com arquivo, código de erro e unidade afetada', function () {
    Storage::fake('local');
    $user = person(regions: ['SP']);
    $this->actingAs($user);

    Livewire::withQueryParams(['erro' => 'veio DES-307-261201143205-K3XQ na tela', 'categoria' => 'SICODE'])->test(Tickets\Create::class)
        ->assertSet('region', 'ES')->assertSet('errorRef', 'DES-307-261201143205-K3XQ')->assertSee('regra do sistema')
        ->call('save')->assertHasErrors(['title', 'description', 'impact'])
        ->set('title', 'Exportar não funciona')->set('description', 'Clico em exportar e nada acontece na tela.')->set('impact', 'stopped')
        ->call('save')->assertHasErrors(['subcategoryId'])
        ->call('pick', 'sub', category('SICODE/Bug')->id)->call('pick', 'topic', category('SICODE/Bug/Exportação e Excel')->id)
        ->set('newFiles', [UploadedFile::fake()->image('tela.png')])->assertCount('files', 1)
        ->call('save')->assertHasNoErrors()->assertRedirect();

    $ticket = Ticket::sole();
    expect($ticket->region)->toBe('ES')->and($ticket->attachments)->toHaveCount(1)->and($ticket->requester_id)->toBe($user->id)
        ->and($ticket->team->name)->toBe('Desenvolvimento')->and($ticket->topic->name)->toBe('Exportação e Excel');
});

test('pedido de desenvolvimento pede escopo e anexo, e guarda as respostas', function () {
    Storage::fake('local');
    $this->actingAs(person());

    $form = Livewire::withQueryParams(['categoria' => 'SICODE', 'sub' => 'Pedido de desenvolvimento'])->test(Tickets\Create::class)
        ->set('title', 'Tela de devolução de material')->set('description', 'Precisamos registrar devoluções das parceiras.')->set('impact', 'minor')
        ->assertSee('Escopo')->call('save')->assertHasErrors(['details.0', 'details.1', 'files']);

    $form->set('details.0', 'Saber o que cada parceira devolveu.')->set('details.1', 'Lista, cadastro e Excel.')
        ->set('newFiles', [UploadedFile::fake()->image('fluxo.png')])->call('save')->assertHasNoErrors();

    expect(Ticket::sole()->details)->toBe([['label' => 'Objetivo', 'value' => 'Saber o que cada parceira devolveu.'], ['label' => 'Escopo', 'value' => 'Lista, cadastro e Excel.']]);
});

test('o gestor reclassifica e a equipe sugerida acompanha', function () {
    $manager = person(['manager']);
    $ticket  = triaged($manager);
    $this->actingAs($manager);

    Livewire::test(Management\Queue::class)->call('act', 'classify', $ticket->id)
        ->set('form.category_id', (string) category('Infraestrutura')->id)->assertSet('form.team_id', (string) category('Infraestrutura')->team_id)
        ->set('form.subcategory_id', (string) category('Infraestrutura/Rede e internet')->id)
        ->call('submitModal')->assertHasErrors('form.reason')
        ->set('form.reason', 'É problema de rede.')->call('submitModal')->assertHasNoErrors();

    expect($ticket->refresh()->team->name)->toBe('Infraestrutura')->and($ticket->events()->where('type', 'classified')->exists())->toBeTrue();
});

test('arquivo perigoso é recusado', function () {
    Storage::fake('local');
    $this->actingAs(person());
    Livewire::test(Tickets\Create::class)->set('newFiles', [UploadedFile::fake()->create('a.php', 5, 'text/x-php')])->assertHasErrors('newFiles.0')->assertCount('files', 0);
});

test('nota interna e arquivo interno não chegam ao solicitante', function () {
    Storage::fake('local');
    $manager   = person(['manager']);
    $requester = person();
    $ticket    = triaged($manager, requester: $requester);
    desk()->comment($ticket, $manager, 'Segredo da equipe', true, [UploadedFile::fake()->image('interno.png')]);
    desk()->comment($ticket, $manager, 'Recado para todos', false, [UploadedFile::fake()->image('publico.png')]);
    [$internal, $public] = TicketAttachment::orderBy('id')->get();

    $this->actingAs($requester);
    Livewire::test(Tickets\Show::class, ['ticket' => $ticket])->assertSee('Recado para todos')->assertDontSee('Segredo da equipe')->assertDontSee('interno.png')
        ->set('body', 'Tentando gravar nota interna')->call('send', true);
    expect($ticket->comments()->where('body', 'Tentando gravar nota interna')->where('internal', true)->exists())->toBeFalse();
    $this->get(route('attachments.show', $internal))->assertForbidden();
    $this->get(route('attachments.show', $public))->assertOk();

    $this->actingAs(person());
    $this->get(route('attachments.show', $public))->assertForbidden();
    $this->get(route('tickets.show', $ticket))->assertForbidden();

    $this->actingAs($manager);
    Livewire::test(Tickets\Show::class, ['ticket' => $ticket])->assertSee('Segredo da equipe');
    $this->get(route('attachments.show', $internal))->assertOk();
});

test('gestor tria pela tela e o desenvolvedor resolve pela ficha', function () {
    $manager   = person(['manager']);
    $developer = person(['agent']);
    $ticket    = openTicket();

    $this->actingAs($manager);
    Livewire::test(Management\Triage::class)->assertSee($ticket->code)->call('act', 'triage', $ticket->id)->assertSet('modal', 'triage')
        ->call('submitModal')->assertHasErrors('form.difficulty_id')
        ->set('form.difficulty_id', App\Models\Difficulty::first()->id)->set("form.team.{$developer->id}", true)
        ->call('submitModal')->assertHasNoErrors()->assertSet('modal', null);
    expect($ticket->refresh()->assignee_id)->toBe($developer->id);

    $this->actingAs($developer);
    Livewire::test(Tickets\Show::class, ['ticket' => $ticket])->call('act', 'start', $ticket->id)->call('act', 'resolve', $ticket->id)
        ->set('form.root_cause_id', App\Models\RootCause::first()->id)->set('form.cause', 'Índice ausente')->set('form.solution', 'Índice criado')->set('form.draft', true)
        ->call('submitModal')->assertHasNoErrors();
    expect($ticket->refresh()->status->value)->toBe('validation')->and(Article::count())->toBe(1);
});

test('solicitante não executa ação da equipe pela tela', function () {
    $requester = person();
    $ticket    = openTicket($requester);
    $this->actingAs($requester);
    Livewire::test(Tickets\Show::class, ['ticket' => $ticket])->call('act', 'triage', $ticket->id)->assertSet('modal', null);
});

test('artigo: escrever, publicar e avaliar; rascunho não aparece para quem só abre chamado', function () {
    $manager = person(['manager']);
    $this->actingAs($manager);
    Livewire::test(Knowledge\Edit::class)->set('form.title', 'Como exportar sem erro')->set('form.category_id', category('SICODE')->id)
        ->set('form.problem', 'Erro ao exportar')->set('form.solution', 'Filtre o período')->set('form.visibility', 'all')->call('save')->assertHasNoErrors();
    $article   = Article::sole();
    $requester = person();

    $this->actingAs($requester)->get(route('knowledge.show', $article))->assertForbidden();
    $this->get(route('knowledge.edit', $article))->assertForbidden();
    $this->actingAs($manager);
    Livewire::test(Knowledge\Show::class, ['article' => $article])->call('publish');
    $this->actingAs($requester);
    Livewire::test(Knowledge\Show::class, ['article' => $article->refresh()])->call('rate', true);
    expect($article->feedback()->where('helpful', true)->count())->toBe(1);
    Livewire::test(Knowledge\Show::class, ['article' => $article])->call('unpublish')->assertForbidden();
});

test('administração salva e deixa rastro', function () {
    $admin = person(['admin'], ['SP', 'ES']);
    $this->actingAs($admin);

    Livewire::test(Admin\Users::class)->call('edit')->set('form.name', 'Nova Pessoa')->set('form.email', 'Nova@Example.com')->set('form.regions', ['SP'])->call('save')->assertHasNoErrors()
        ->call('edit', $admin->id)->set('form.roles', ['requester'])->call('save')->assertHasErrors('form.roles');
    expect(User::firstWhere('email', 'nova@example.com')->regions)->toBe(['SP'])->and($admin->refresh()->roles)->toBe(['admin']);

    Livewire::test(Admin\Catalogs::class)->set('tab', 'difficulties')->call('edit')->set('form.name', 'Colossal')->set('form.points', 13)->call('save')->assertHasNoErrors();
    Livewire::test(Admin\Sla::class)->set('hours.critical.fix', 6)->set('settings.reopen_days', 15)->call('save')->assertHasNoErrors();
    expect(SlaPolicy::for(App\Enums\Priority::Critical)->fix_minutes)->toBe(360)->and(App\Models\Setting::value('reopen_days'))->toBe(15);

    Livewire::test(Admin\Calendars::class)->set('week.1.0', '12:00')->set('week.1.1', '08:00')->call('saveWeek')->assertHasErrors('week.1')
        ->set('date', '2026-12-30')->set('name', 'Recesso')->call('addHoliday')->assertHasNoErrors()->assertSee('Recesso');
    $developer = person(['agent']);
    Livewire::test(Admin\Absences::class)->set('form.user_id', $developer->id)->set('form.starts_on', '2026-12-10')->set('form.ends_on', '2026-12-11')->call('save')->assertHasNoErrors();
    expect(Audit::count())->toBeGreaterThanOrEqual(5);
});

test('desativar a pessoa derruba o acesso na hora', function () {
    $user = person();
    $this->actingAs($user)->get('/')->assertOk();
    $user->update(['active' => false]);
    $this->get('/')->assertRedirect();
    $this->assertGuest();
});

test('os relatórios exportam planilha', function () {
    $this->actingAs(person(['manager'], ['SP', 'ES']));
    Livewire::test(Reports\Overview::class)->call('export')->assertFileDownloaded();
    Livewire::test(Reports\Team::class)->call('export')->assertFileDownloaded();
});

it('no quadro, soltar o cartão em outra coluna roda a ação da passagem ou abre o formulário dela', function () {
    $manager = person(['manager']);
    $agent   = person(['agent']);
    $agent->teams()->attach(App\Models\Team::firstWhere('name', 'Desenvolvimento'));
    $new    = openTicket();
    $queued = triaged($manager, [$agent->id => 100]);

    $this->actingAs($manager);
    Livewire::test(App\Livewire\Management\Board::class)
        ->call('drop', $new->id, 0, 'queued')->assertSet('modal', 'triage')->assertSet('modalTicketId', $new->id)
        ->call('closeModal')
        ->call('drop', $queued->id, 0, 'new')->assertDispatched('desk-toast', message: 'Chamado já triado não volta para Novo.')
        ->call('drop', $queued->id, 0, 'in_progress');

    expect($queued->refresh()->status)->toBe(App\Enums\TicketStatus::InProgress);

    Livewire::test(App\Livewire\Management\Board::class)->call('drop', $queued->id, 0, 'validation')->assertSet('modal', 'resolve');
});

it('o administrador age na fila como o gestor', function () {
    $ticket = openTicket();
    $this->actingAs(person(['admin']));

    Livewire::test(App\Livewire\Management\Queue::class)->call('act', 'triage', $ticket->id)->assertSet('modal', 'triage');
});
