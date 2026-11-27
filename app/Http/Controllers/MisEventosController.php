<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MisEventosController extends Controller
{
    public function index(Request $request)
    {
        $disertante = $request->user()->disertante;

        abort_unless($disertante, 403);

        $eventos = Evento::whereHas('disertantes', fn ($q) => $q->whereKey($disertante->id))
            ->with(['categoria:id,nombre,color', 'lugar:id,nombre'])
            ->withCount(['inscripciones as inscriptos_count' => fn ($q) => $q->activas()])
            ->orderBy('fecha_inicio')
            ->get();

        [$pasados, $proximos] = $eventos->partition(fn ($evento) => $evento->estado === 'finalizado' || $evento->terminado());

        return Inertia::render('MisEventos/Index', [
            'proximos' => $proximos->values(),
            'pasados' => $pasados->sortByDesc('fecha_inicio')->values(),
            'disertanteId' => $disertante->id,
        ]);
    }
}
