<?php

namespace App\Http\Controllers;

use App\Models\UserTour;
use App\Support\Tours\{TourRegistry, TourService};
use Illuminate\Http\{Request, Response};
use Illuminate\Validation\Rule;

/** Registra que o usuário terminou ou pulou um tutorial de novidade (chamado pelo resources/js/tours). */
class TourController extends Controller
{
    public function store(Request $request, string $tour, TourRegistry $registry, TourService $service): Response
    {
        $found = $registry->find($tour);
        abort_if($found === null, 404);

        $data = $request->validate([
            'status'    => ['required', Rule::in([UserTour::DONE, UserTour::SKIPPED])],
            'last_step' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $service->record($request->user(), $found, $data['status'], (int) ($data['last_step'] ?? 0));

        return response()->noContent();
    }
}
