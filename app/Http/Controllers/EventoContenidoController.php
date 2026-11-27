<?php

namespace App\Http\Controllers;

use App\Http\Requests\EditarContenidoEventoRequest;
use App\Models\Evento;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;

class EventoContenidoController extends Controller
{
    #[Middleware('permission:editar eventos|editar contenido evento')]
    public function edit(Request $request, Evento $evento)
    {
        abort_unless($evento->puedeEditarContenido($request->user()), 403);

        if (!$evento->sePuedeEditar()) {
            return redirect()
                ->route('eventos.show', $evento)
                ->with('error', 'No se puede editar un evento finalizado o cancelado.');
        }

        return Inertia::render('Eventos/EditarContenido', [
            'evento' => $evento->only(['id', 'titulo', 'descripcion', 'imagen_url']),
        ]);
    }

    #[Middleware('permission:editar eventos|editar contenido evento')]
    public function update(EditarContenidoEventoRequest $request, Evento $evento)
    {
        abort_unless($evento->puedeEditarContenido($request->user()), 403);

        if (!$evento->sePuedeEditar()) {
            return redirect()
                ->route('eventos.show', $evento)
                ->with('error', 'No se puede editar un evento finalizado o cancelado.');
        }

        $datos = $request->validated();

        $evento->update([
            'titulo' => $datos['titulo'],
            'descripcion' => $datos['descripcion'],
        ]);

        if ($request->hasFile('imagen')) {
            $evento->borrarImagen();
            $evento->update(['imagen' => $request->file('imagen')->store('eventos', 'public')]);
        } elseif ($request->boolean('quitar_imagen')) {
            $evento->borrarImagen();
            $evento->update(['imagen' => null]);
        }

        return redirect()
            ->route('eventos.show', $evento)
            ->with('success', 'Contenido del evento actualizado.');
    }
}
