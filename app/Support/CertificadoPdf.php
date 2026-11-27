<?php

namespace App\Support;

use App\Models\Evento;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

class CertificadoPdf
{
    // lo usan el certificado de asistente y el de disertante
    public static function datos(Evento $evento, string $nombre, ?string $dni, string $caracter, string $numero, string $codigo): array
    {
        $evento->loadMissing(['categoria', 'lugar', 'disertantes', 'organizador']);
        $categoria = Str::lower($evento->categoria->nombre);
        $femenino = Str::endsWith($categoria, 'a');
        $urlVerificacion = route('certificados.verificar', $codigo);

        return [
            'evento' => $evento,
            'nombre' => $nombre,
            'dni' => $dni,
            'caracter' => $caracter,
            'actividad' => $caracter === 'disertante'
                ? ($femenino ? "de la {$categoria}" : "del {$categoria}")
                : ($femenino ? "a la {$categoria}" : "al {$categoria}"),
            'numero' => $numero,
            'codigo' => $codigo,
            'urlVerificacion' => $urlVerificacion,
            'qr' => 'data:image/svg+xml;base64,'.base64_encode(
                (new Writer(new ImageRenderer(new RendererStyle(200, 0), new SvgImageBackEnd)))->writeString($urlVerificacion)
            ),
            'logo' => self::logo(),
            'firma' => array_filter(config('eventos.certificado')) ? config('eventos.certificado') : null,
        ];
    }

    public static function descargar(array $datos, string $archivo)
    {
        return Pdf::loadView('pdf.certificado', $datos)
            ->setPaper('a4', 'landscape')
            ->download($archivo);
    }

    private static function logo(): ?string
    {
        $ruta = config('app.logo') ? public_path(config('app.logo')) : null;

        if (!$ruta || !is_file($ruta)) {
            return null;
        }

        $tipo = Str::endsWith($ruta, '.svg') ? 'image/svg+xml' : 'image/png';

        return "data:{$tipo};base64,".base64_encode(file_get_contents($ruta));
    }
}
