<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Routing\Attributes\Controllers\Middleware;
use Inertia\Inertia;

class AsistenciaQrController extends Controller
{
    #[Middleware('permission:tomar asistencia')]
    public function proyectar(Request $request, Evento $evento)
    {
        abort_unless($evento->puedeEditarContenido($request->user()), 403);

        $evento->load('lugar:id,nombre');
        $abierta = $evento->asistenciaQrAbierta();
        $confirmadas = $evento->inscripciones()->where('estado', 'confirmada');

        return Inertia::render('Qr/Proyectar', [
            'evento' => $evento->only(['id', 'titulo', 'fecha_inicio', 'fecha_fin', 'lugar']),
            'abierta' => $abierta,
            'desde' => $evento->inicioAsistenciaQr(),
            'terminado' => $evento->terminado() || $evento->estado === 'cancelado',
            // el qr se arma aca para que la url firmada no pase por javascript
            'qr' => $abierta ? $this->qrSvg($evento->urlAsistenciaQr()) : null,
            'presentes' => [
                'presentes' => (clone $confirmadas)->where('asistio', true)->count(),
                'total' => $confirmadas->count(),
            ],
        ]);
    }

    public function marcar(Request $request, Evento $evento)
    {
        $resultado = fn (bool $ok, string $mensaje) => Inertia::render('Qr/Resultado', [
            'ok' => $ok,
            'mensaje' => $mensaje,
            'evento' => $evento->titulo,
        ]);

        if (!$request->hasValidSignature(absolute: false)) {
            return $resultado(false, 'El código venció, volvé a escanear.');
        }

        if (now()->lt($evento->inicioAsistenciaQr())) {
            return $resultado(false, 'La asistencia se habilita 15 minutos antes.');
        }

        if ($evento->estado === 'cancelado' || $evento->terminado()) {
            return $resultado(false, 'La toma de asistencia de este evento ya cerró.');
        }

        $inscripcion = $evento->inscripciones()
            ->where('user_id', $request->user()->id)
            ->where('estado', 'confirmada')
            ->first();

        if (!$inscripcion) {
            return $resultado(false, 'No estás inscripto a este evento.');
        }

        if ($inscripcion->asistio) {
            return $resultado(false, 'Tu asistencia ya estaba registrada.');
        }

        $inscripcion->update([
            'asistio' => true,
            'asistencia_marcada_at' => now(),
            'asistencia_via' => 'qr',
        ]);

        return $resultado(true, 'Asistencia registrada.');
    }

    private function qrSvg(string $url): string
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(400, 1), new SvgImageBackEnd)))->writeString($url);

        return trim(substr($svg, strpos($svg, "\n") + 1));
    }
}
