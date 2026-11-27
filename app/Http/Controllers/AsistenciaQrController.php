<?php

namespace App\Http\Controllers;

use App\Models\Evento;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AsistenciaQrController extends Controller
{
    public function marcar(Request $request, Evento $evento)
    {
        $resultado = fn (bool $ok, string $mensaje) => Inertia::render('Qr/Resultado', [
            'ok' => $ok,
            'mensaje' => $mensaje,
            'evento' => $evento->titulo,
        ]);

        if (!$request->hasValidSignature()) {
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
}
