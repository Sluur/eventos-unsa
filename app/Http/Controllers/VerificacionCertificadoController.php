<?php

namespace App\Http\Controllers;

use App\Models\DisertanteEvento;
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

        $certificado = null;

        if ($inscripcion) {
            $certificado = $this->datos($inscripcion->evento, $inscripcion->certificado_numero, $inscripcion->nombreDestino(), $inscripcion->dniTitular(), 'Asistente');
        } elseif ($disertante = DisertanteEvento::with(['disertante.user', 'evento'])->where('certificado_codigo', $codigo)->first()) {
            $persona = $disertante->disertante;
            $certificado = $this->datos($disertante->evento, $disertante->certificado_numero, "{$persona->nombre} {$persona->apellido}", $persona->user?->dni, 'Disertante');
        }

        return Inertia::render('Certificados/Verificar', [
            'codigo' => $codigo,
            'certificado' => $certificado,
        ]);
    }

    private function datos($evento, string $numero, string $nombre, ?string $dni, string $caracter): array
    {
        return [
            'numero' => $numero,
            'nombre' => $nombre,
            'dni' => $this->ocultarDni($dni),
            'caracter' => $caracter,
            'evento' => $evento->titulo,
            'fecha' => $evento->fecha_inicio->format('d/m/Y'),
            'carga_horaria' => $evento->cargaHoraria(),
        ];
    }

    private function ocultarDni(?string $dni): ?string
    {
        return $dni ? '****'.substr($dni, -4) : null;
    }
}
