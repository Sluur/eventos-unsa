<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMaterialRequest;
use App\Models\Evento;
use App\Models\Material;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class MaterialController extends Controller
{
    #[Middleware('permission:editar eventos|editar contenido evento')]
    public function store(StoreMaterialRequest $request, Evento $evento)
    {
        abort_unless($evento->puedeEditarContenido($request->user()), 403);

        $archivo = $request->validated()['archivo'];
        $nombre = $request->validated()['nombre'] ?? null;

        $evento->materiales()->create([
            'nombre' => $nombre ?: pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME),
            'archivo' => $archivo->store("materiales/evento-{$evento->id}", 'local'),
            'subido_por' => $request->user()->id,
        ]);

        return back()->with('success', 'Material subido correctamente.');
    }

    #[Middleware('permission:listar eventos')]
    public function show(Request $request, Material $material)
    {
        abort_unless($material->evento->puedeVerMateriales($request->user()), 403);
        abort_unless(Storage::disk('local')->exists($material->archivo), 404);

        $extension = pathinfo($material->archivo, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($material->archivo, "{$material->nombre}.{$extension}");
    }

    #[Middleware('permission:editar eventos|editar contenido evento')]
    public function destroy(Request $request, Material $material)
    {
        abort_unless($material->evento->puedeEditarContenido($request->user()), 403);

        $material->borrarArchivo();
        $material->delete();

        return back()->with('success', 'Material eliminado.');
    }
}
