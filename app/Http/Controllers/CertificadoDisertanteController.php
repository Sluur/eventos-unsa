<?php

namespace App\Http\Controllers;

use App\Models\Disertante;
use App\Models\Evento;
use App\Support\CertificadoPdf;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Illuminate\Support\Str;

class CertificadoDisertanteController extends Controller
{
    #[Middleware('permission:listar eventos')]
    public function show(Request $request, Evento $evento, Disertante $disertante)
    {
        $usuario = $request->user();
        $esElDisertante = $usuario->disertante?->id === $disertante->id;

        // el organizador lo baja para los disertantes que no tienen cuenta
        abort_unless($esElDisertante || $evento->puedeGestionar($usuario), 403);
        abort_unless($evento->disertantes()->whereKey($disertante->id)->exists(), 404);
        abort_unless(
            $evento->estado !== 'cancelado' && ($evento->estado === 'finalizado' || $evento->terminado()),
            403,
            'El certificado de disertante está disponible cuando termina el evento.',
        );

        if ($esElDisertante && !$usuario->dni) {
            return redirect()
                ->route('profile.edit')
                ->with('error', 'Para descargar el certificado, primero completá tu DNI.');
        }

        $registro = $disertante->certificadoEn($evento);

        $datos = CertificadoPdf::datos(
            $evento,
            "{$disertante->nombre} {$disertante->apellido}",
            $disertante->user?->dni,
            'disertante',
            $registro->certificado_numero,
            $registro->certificado_codigo,
        );

        return CertificadoPdf::descargar($datos, 'certificado-disertante-'.Str::slug($evento->titulo).'.pdf');
    }
}
