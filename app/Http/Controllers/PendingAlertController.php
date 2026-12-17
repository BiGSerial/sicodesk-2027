<?php

namespace App\Http\Controllers;

use App\Services\PendingAlert\PendingAlertService;
use Illuminate\Http\{Request, Response};
use Illuminate\Validation\Rule;

/** Aviso diário de pendências (docs/AVISO_DE_PENDENCIAS.md), chamado pelo resources/js/ops/pending-alert.js. */
class PendingAlertController extends Controller
{
    /** A janela pronta; 204 = nada vencido nem vencendo, ou já confirmado hoje. */
    public function show(Request $request, PendingAlertService $service): Response
    {
        $items = $service->shouldAsk($request->user()) ? $service->itemsFor($request->user()) : collect();

        return $items->isEmpty() ? response()->noContent() : response()->view('pending-alert.modal', ['items' => $items]);
    }

    public function store(Request $request, PendingAlertService $service): Response
    {
        $data = $request->validate(['action' => ['required', Rule::in(['confirm', 'snooze'])]]);
        $data['action'] === 'confirm' ? $service->confirm($request->user()) : $service->snooze($request->user());

        return response()->noContent();
    }
}
