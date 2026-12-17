<?php

use App\Livewire\Admin\Catalogs;
use App\Models\{Category, Team};
use Livewire\Livewire;

it('chamado escolhe qualquer unidade ativa, e só ativa', function () {
    $ticket = openTicket(person(regions: ['SP']), ['region' => 'ES']);
    expect($ticket->region)->toBe('ES');

    expect(fn () => openTicket(null, ['region' => 'XX']))->toThrow(Illuminate\Validation\ValidationException::class);
});

it('o administrador monta o catálogo em até três níveis, com regras que os de baixo herdam', function () {
    $this->actingAs(person(['admin']));
    $infra = Team::firstWhere('name', 'Infraestrutura');

    Livewire::test(Catalogs::class)->call('edit')
        ->set('form.name', 'Telefonia')->set('form.icon', 'ri-phone-line')->set('form.team_id', (string) $infra->id)->set('form.requires_files', '1')
        ->call('save')->assertHasNoErrors();
    $root = Category::firstWhere('name', 'Telefonia');

    Livewire::test(Catalogs::class)->call('edit', 0, $root->id)->set('form.name', 'Ramal')
        ->call('addField')->set('form.fields.0.label', 'Número do ramal')->set('form.fields.0.required', true)->call('save')->assertHasNoErrors();
    $sub = Category::firstWhere('name', 'Ramal');

    Livewire::test(Catalogs::class)->call('edit', 0, $sub->id)->set('form.name', 'Ramal mudo')->call('save')->assertHasNoErrors();
    $topic = Category::firstWhere('name', 'Ramal mudo');

    expect([$sub->level, $topic->level])->toBe([2, 3])
        ->and($topic->effectiveTeamId())->toBe($infra->id)->and($topic->requiresFiles())->toBeTrue()
        ->and(array_column($topic->effectiveFields(), 'label'))->toBe(['Número do ramal'])
        ->and($topic->path())->toBe('Telefonia › Ramal › Ramal mudo');

    Livewire::test(Catalogs::class)->call('edit', 0, $topic->id)->assertStatus(422);
});

it('atendente só assume chamado das suas equipes, definidas no cadastro de usuário', function () {
    $this->actingAs(person(['admin']));
    $agent = person(['agent']);
    $dev   = Team::firstWhere('name', 'Desenvolvimento');

    Livewire::test(App\Livewire\Admin\Users::class)->call('edit', $agent->id)->set('form.teams', [(string) $dev->id])->call('save')->assertHasNoErrors();

    expect($agent->refresh()->inTeam($dev->id))->toBeTrue()->and($agent->inTeam(Team::firstWhere('name', 'Suporte')->id))->toBeFalse();
});
