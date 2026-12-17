<?php

use App\Http\Controllers\{AttachmentController, LoginController};
use App\Livewire\{Admin, Home, Knowledge, Management, Reports, Tickets};
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/entrar', [LoginController::class, 'show'])->name('login');
    Route::post('/entrar/demonstracao', [LoginController::class, 'demo'])->middleware('throttle:30,1')->name('login.demo');
    Route::get('/entrar/central', [LoginController::class, 'redirect'])->middleware('throttle:30,1')->name('login.redirect');
    Route::get('/entrar/retorno', [LoginController::class, 'callback'])->middleware('throttle:30,1')->name('login.callback');
});

Route::post('/entrar/encerrar', [LoginController::class, 'backchannelLogout'])->middleware('throttle:120,1')->name('login.backchannel');

Route::middleware(['auth', 'active'])->group(function () {
    // Tutoriais: o que a pessoa já viu (padrão de tutoriais da família SICODE).
    Route::get('/avisos/pendencias', [App\Http\Controllers\PendingAlertController::class, 'show'])->name('pending_alert.show');
    Route::post('/avisos/pendencias', [App\Http\Controllers\PendingAlertController::class, 'store'])->middleware('throttle:30,1')->name('pending_alert.store');
    Route::post('/tutoriais/{tour}', [App\Http\Controllers\TourController::class, 'store'])->middleware('throttle:30,1')->name('tours.store');

    Route::post('/sair', [LoginController::class, 'logout'])->name('logout');

    Route::get('/', Home::class)->name('home');
    Route::get('/chamados', Tickets\Mine::class)->name('tickets.mine');
    Route::get('/chamados/novo', Tickets\Create::class)->name('tickets.create');
    Route::get('/chamados/{ticket}', Tickets\Show::class)->name('tickets.show');
    Route::get('/evidencias/{attachment}', AttachmentController::class)->name('attachments.show');

    Route::get('/conhecimento', Knowledge\Index::class)->name('knowledge.index');
    Route::get('/conhecimento/novo', Knowledge\Edit::class)->middleware('can:desk.team')->name('knowledge.create');
    Route::get('/conhecimento/{article}', Knowledge\Show::class)->name('knowledge.show');
    Route::get('/conhecimento/{article}/editar', Knowledge\Edit::class)->name('knowledge.edit');

    Route::get('/atendimento', Tickets\Stack::class)->middleware('can:desk.agent')->name('work.stack');

    Route::prefix('gestao')->name('management.')->group(function () {
        Route::get('/triagem', Management\Triage::class)->middleware('can:desk.manager')->name('triage');
        Route::get('/fila', Management\Queue::class)->middleware('can:desk.team')->name('queue');
        Route::get('/quadro', Management\Board::class)->middleware('can:desk.team')->name('board');
    });

    Route::prefix('relatorios')->name('reports.')->group(function () {
        Route::get('/painel', Reports\Overview::class)->middleware('can:desk.manager')->name('overview');
        Route::get('/equipe', Reports\Team::class)->middleware('can:desk.performance')->name('team');
    });

    Route::prefix('admin')->name('admin.')->middleware('can:desk.admin')->group(function () {
        Route::get('/usuarios', Admin\Users::class)->name('users');
        Route::get('/catalogos', Admin\Catalogs::class)->name('catalogs');
        Route::get('/prazos', Admin\Sla::class)->name('sla');
        Route::get('/calendario', Admin\Calendars::class)->name('calendars');
        Route::get('/ausencias', Admin\Absences::class)->name('absences');
        Route::get('/auditoria', Admin\Audits::class)->name('audits');
    });
});
