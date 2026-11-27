<?php

namespace App\Http\Controllers;

use App\Models\Inscripcion;
use Illuminate\Support\Str;
use Inertia\Inertia;

class VerificacionCertificadoController extends Controller
{
    public function index()
    {
        return Inertia::render('Certificados/Verificar', [
            'codigo' => '',
            'certificado' => null,
        ]);
    }

    public function show(string $codigo)
    {
        $codigo = Str::upper(trim($codigo));

        $inscripcion = Inscripcion::with(['user', 'evento'])
            ->where('certificado_codigo', $codigo)
            ->first();

        return Inertia::render('Certificados/Verificar', [
            'codigo' => $codigo,
            'certificado' => $inscripcion ? [
                'numero' => $inscripcion->certificado_numero,
                'nombre' => $inscripcion->nombreDestino(),
                'dni' => $this->ocultarDni($inscripcion->dniTitular()),
                'caracter' => 'Asistente',
                'evento' => $inscripcion->evento->titulo,
                'fecha' => $inscripcion->evento->fecha_inicio->format('d/m/Y'),
                'carga_horaria' => $inscripcion->evento->cargaHoraria(),
            ] : null,
        ]);
    }

    private function ocultarDni(?string $dni): ?string
    {
        return $dni ? '****'.substr($dni, -4) : null;
    }
}
