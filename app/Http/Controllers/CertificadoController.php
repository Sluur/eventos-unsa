<?php

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use App\Support\CertificadoPdf;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CertificadoController extends Controller
{
    public function show(Request $request, Inscripcion $inscripcion)
    {
        $esDuenio = $request->user() && $inscripcion->user_id === $request->user()->id;

        abort_unless($request->hasValidSignature() || $esDuenio, 403);
        abort_unless(
            $inscripcion->puedeResponderEncuesta(),
            403,
            'El certificado está disponible cuando termina el evento y tu asistencia está registrada.',
        );

        if (!$inscripcion->encuesta()->exists()) {
            return redirect($inscripcion->urlEncuesta($request->hasValidSignature()))
                ->with('error', 'Antes de descargar el certificado, respondé la encuesta del evento.');
        }

        if ($inscripcion->user && !$inscripcion->user->dni) {
            return redirect()
                ->route('profile.edit')
                ->with('error', 'Para descargar el certificado, primero completá tu DNI.');
        }

        $inscripcion->emitirCertificado();

        $datos = CertificadoPdf::datos(
            $inscripcion->evento,
            $inscripcion->nombreDestino(),
            $inscripcion->dniTitular(),
            'asistente',
            $inscripcion->certificado_numero,
            $inscripcion->certificado_codigo,
        );

        return CertificadoPdf::descargar($datos, 'certificado-'.Str::slug($inscripcion->evento->titulo).'.pdf');
    }
}
