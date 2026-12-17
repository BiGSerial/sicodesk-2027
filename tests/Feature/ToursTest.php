<?php

use App\Models\{User, UserTour};
use App\Support\Tours\{Tour, TourRegistry, TourService};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Blade, File, Route};

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class));

function tourOf(User $user, string $key, string $route): array
{
    return collect(app(TourService::class)->forPage($user, $route))->firstWhere('key', $key);
}

it('todo tour do registro tem chave única, rota existente, validade e âncora que existe em alguma tela', function () {
    $tours = app(TourRegistry::class)->all();
    preg_match_all('/data-tour="([^"]+)"/', collect(File::allFiles(resource_path('views')))->map(fn ($f) => $f->getContents())->implode("\n"), $m);
    $anchors = implode(' ', array_unique($m[1]));
    $navs    = collect(File::allFiles(app_path('Support/Menu')))->map(fn ($f) => $f->getContents())->implode("\n");

    expect(collect($tours)->pluck('key')->duplicates())->toBeEmpty();

    foreach ($tours as $tour) {
        expect($tour->until === null || strtotime($tour->until) !== false)->toBeTrue()->and($tour->steps)->not->toBeEmpty();

        foreach ($tour->routes as $route) {
            expect($route === '*' || Route::has($route))->toBeTrue("rota {$route}");
        }

        foreach ($tour->steps as $step) {
            $found = str_starts_with($step['anchor'], 'nav.')
                ? str_contains($navs, "'" . substr($step['anchor'], 4) . "'")
                : str_contains($anchors, $step['anchor']);

            expect($found)->toBeTrue("âncora {$step['anchor']} do tour {$tour->key}");
        }
    }
});

it('abre sozinho até o usuário ver, e de novo quando a versão sobe', function () {
    $user = person(['agent']);
    expect(tourOf($user, 'pilha', 'work.stack')['auto'])->toBeTrue();

    $this->actingAs($user)->postJson(route('tours.store', ['tour' => 'pilha']), ['status' => 'done', 'last_step' => 3])->assertNoContent();
    expect(tourOf($user, 'pilha', 'work.stack')['auto'])->toBeFalse()
        ->and(tourOf(person(['agent']), 'pilha', 'work.stack')['auto'])->toBeTrue();

    // rever e pular não rebaixa quem concluiu
    $this->postJson(route('tours.store', ['tour' => 'pilha']), ['status' => 'skipped', 'last_step' => 1])->assertNoContent();
    expect(UserTour::sole())->status->toBe('done')->last_step->toBe(3);

    $this->mock(TourRegistry::class)->shouldReceive('forRoute')->andReturn([new Tour('pilha', 'x', 'x', 'x', ['home'], '2099-01-01', [['anchor' => 'a', 'title' => 'a', 'text' => 'a']], 2)]);
    expect(app(TourService::class)->forPage($user, 'home')[0]['auto'])->toBeTrue();
});

it('fora da validade, em visão de outro usuário ou sem a tabela, só pelo botão', function () {
    $user = person(['agent']);

    $this->travelTo('2035-01-01');
    expect(tourOf($user, 'pilha', 'work.stack')['auto'])->toBeFalse();
    $this->travelBack();

    session(['impersonate' => 'x']);
    expect(tourOf($user, 'pilha', 'work.stack')['auto'])->toBeFalse();
    app(TourService::class)->record($user, app(TourRegistry::class)->find('pilha'), 'done', 3);
    expect(UserTour::count())->toBe(0);
    session()->forget('impersonate');

    UserTour::resolveConnection()->beforeExecuting(function (string &$query) {
        $query = str_replace('user_tours', 'user_tours_ausente', $query);
    });
    expect(tourOf($user, 'pilha', 'work.stack')['auto'])->toBeFalse();
});

it('recusa tour desconhecido, situação inválida e visitante', function () {
    $this->postJson(route('tours.store', ['tour' => 'pilha']), ['status' => 'done'])->assertUnauthorized();
    $this->actingAs(person(['agent']));
    $this->postJson(route('tours.store', ['tour' => 'nao-existe']), ['status' => 'done'])->assertNotFound();
    $this->postJson(route('tours.store', ['tour' => 'pilha']), ['status' => 'outro'])->assertUnprocessable();
});

it('o comando faz abrir de novo', function () {
    $user = person(['agent']);
    app(TourService::class)->record($user, app(TourRegistry::class)->find('pilha'), 'done', 3);
    $this->artisan('tours:reset', ['email' => $user->email])->assertSuccessful();
    expect(UserTour::count())->toBe(0);
});

it('a simulação é só HTML de exemplo: sem Livewire, rota ou link, com dados fictícios', function () {
    foreach (app(TourRegistry::class)->all() as $tour) {
        $demo = array_filter($tour->steps, fn ($step) => str_starts_with($step['anchor'], 'demo.'));
        expect($demo === [] || $tour->demoView() !== null)->toBeTrue("simulação do tour {$tour->key}");

        if ($view = $tour->demoView()) {
            $html = view($view)->render();
            expect($html)->toContain('data-tour-stage')->toContain('Nada é gravado')->not->toContain('wire:')->not->toContain('href=')->not->toContain('<form');

            foreach ($demo as $step) {
                expect($html)->toContain('data-tour="' . $step['anchor'] . '"');
            }
        }
    }
});

it('a lista do "?" traz os tutoriais da tela por tema, com "Novo" no que a pessoa não viu', function () {
    $this->actingAs($user = person(['agent']));
    Route::get('/tour-teste', fn () => Blade::render('<x-tour.launcher />'))->middleware('web')->name('management.queue');
    Route::getRoutes()->refreshNameLookups();
    app(TourService::class)->record($user, app(TourRegistry::class)->find('fila'), 'done', 2);

    $this->get('/tour-teste')->assertOk()->assertDontSee('Como abrir um chamado')
        ->assertSeeInOrder(['tour-topic-title">Gestão', 'Como preencher a triagem', 'data-tour-new >Novo', 'Como organizar a fila', 'data-tour-new  hidden'], false);
});

it('a busca de telas e o próprio "?" valem em qualquer tela, o "?" por último, para quem ainda não viu', function () {
    $user = person(['agent']);

    $page = fn (string $route) => collect(app(TourService::class)->forPage($user, $route))->whereNull('modal');

    expect($page('home')->pluck('key')->all())->toBe(['busca-telas', TourRegistry::HELP])
        ->and(collect(app(TourService::class)->forPage($user, 'work.stack'))->last()['key'])->toBe(TourRegistry::HELP)
        ->and(tourOf($user, TourRegistry::HELP, 'home')['auto'])->toBeTrue();

    app(TourService::class)->record($user, app(TourRegistry::class)->find(TourRegistry::HELP), 'skipped', 1);
    expect(tourOf($user, TourRegistry::HELP, 'home')['auto'])->toBeFalse();
});

it('tutorial de modal aponta para um modal que existe, e os passos estão na mesma view dele', function () {
    $tours = array_filter(app(TourRegistry::class)->all(), fn (Tour $tour) => $tour->modal !== null);
    $views = collect(File::allFiles(resource_path('views')))->map(fn ($f) => $f->getContents());
    expect($tours)->not->toBeEmpty();

    foreach ($tours as $tour) {
        // O nome vem fixo (tour="x") ou de um mapa no próprio modal (:tour="[... => 'x']").
        $view = $views->first(fn (string $html) => preg_match('/(<x-ops\.modal[^>]* tour|data-tour-modal)="' . $tour->modal . '"/', $html) === 1
            || (str_contains($html, '<x-ops.modal') && str_contains($html, ' tour="' . $tour->modal . '"'))
            || (str_contains($html, ':tour="') && str_contains($html, "=> '{$tour->modal}'")));
        expect($view)->not->toBeNull("modal {$tour->modal}");

        foreach ($tour->steps as $step) {
            expect($view)->toContain('data-tour="' . $step['anchor'] . '"');
        }
    }

    expect(Blade::render('<x-ops.modal title="x" close="fechar" tour="detalhe">y</x-ops.modal>'))->toContain('data-tour-modal="detalhe"')
        ->and(Blade::render('<x-ops.modal title="x" close="fechar">y</x-ops.modal>'))->not->toContain('data-tour-modal');
});

it('tutorial com formulário ou ação simulada avisa a restrição, e os textos são curtos', function () {
    foreach (app(TourRegistry::class)->all() as $tour) {
        foreach ($tour->steps as $step) {
            expect(mb_strlen($step['text']))->toBeLessThanOrEqual(170, "texto de {$step['anchor']}")
                ->and(mb_strlen($step['rule'] ?? ''))->toBeLessThanOrEqual(150, "restrição de {$step['anchor']}");

            if (str_ends_with($step['anchor'], '-form')) {
                expect($step)->toHaveKey('rule');
            }
        }
    }
});

it('toda janela é apresentada inteira, dizendo o que é, antes dos pontos dela', function () {
    foreach (app(TourRegistry::class)->all() as $tour) {
        if ($tour->modal !== null) {
            expect($tour->intro)->toHaveKeys(['title', 'text'], "modal {$tour->modal}")->and(mb_strlen($tour->intro['text']))->toBeLessThanOrEqual(170);
        }

        if ($tour->demoView() === null) {
            continue;
        }

        // A cena do resultado (<x-tour.done>) já é a explicação inteira.
        preg_match_all('/<x-tour\.scene([^>]*)>(.*?)<\/x-tour\.scene>/s', File::get(resource_path("views/tours/{$tour->key}.blade.php")), $scenes, PREG_SET_ORDER);
        expect($scenes)->not->toBeEmpty();

        foreach ($scenes as [, $attributes, $body]) {
            expect(preg_match("/ intro='[^']{20,170}'/", $attributes) === 1)->toBe(!str_contains($body, '<x-tour.done'), "{$tour->key}:{$attributes}");
        }
    }
});
