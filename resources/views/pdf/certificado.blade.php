<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Certificado</title>
    <style>
        @page { margin: 10mm; }
        body { margin: 0; font-family: 'DejaVu Sans', sans-serif; color: #1c2b33; }
        .hoja { border: 3px solid #1f4e5f; padding: 2mm; }
        .interior { border: 1px solid #1f4e5f; height: 172mm; padding: 9mm 16mm 0; text-align: center; }
        .cuerpo { height: 120mm; }
        .institucion { font-size: 12px; color: #1f4e5f; }
        .institucion strong { font-size: 14px; }
        .logo { height: 16mm; margin-bottom: 2mm; }
        h1 { margin: 9mm 0 0; font-size: 32px; color: #1f4e5f; }
        .certifica { font-size: 14px; margin: 9mm 0 0; }
        .nombre { font-size: 28px; font-weight: bold; margin: 3mm 0 1mm; }
        .dni { font-size: 14px; margin: 0 0 6mm; }
        .texto { font-size: 14px; line-height: 1.7; margin: 0 6mm; }
        .titulo { font-weight: bold; }
        .resolucion { font-size: 13px; margin-top: 4mm; }
        .firmas { width: 100%; }
        .firmas td { font-size: 11px; vertical-align: bottom; }
        .firma { border-top: 1px solid #1c2b33; padding-top: 1.5mm; width: 62mm; margin: 0 auto; text-align: center; }
        .pie { width: 100%; margin-top: 7mm; border-top: 1px solid #c9d6dc; padding-top: 2mm; }
        .pie td { font-size: 9px; color: #4a5a63; vertical-align: middle; text-align: left; }
        .qr { width: 20mm; height: 20mm; }
    </style>
</head>
<body>
    @php($fecha = fn ($dia) => $dia->locale('es')->translatedFormat('j \d\e F \d\e Y'))
    @php($disertantes = $evento->disertantes->map(fn ($d) => "{$d->nombre} {$d->apellido}")->join(', ', ' y '))
    <div class="hoja">
        <div class="interior">
            <div class="cuerpo">
            <div class="institucion">
                @if ($logo)
                    <img src="{{ $logo }}" class="logo" alt=""><br>
                @endif
                <strong>Universidad Nacional de Salta</strong> · Facultad de Ciencias Exactas
            </div>

            <h1>{{ $caracter === 'disertante' ? 'Certificado de disertante' : 'Certificado de asistencia' }}</h1>

            <p class="certifica">Se certifica que</p>
            <p class="nombre">{{ $nombre }}</p>
            @if ($dni)
                <p class="dni">DNI {{ number_format((int) $dni, 0, ',', '.') }}</p>
            @endif

            <p class="texto">
                @if ($caracter === 'disertante')
                    participó en carácter de disertante {{ $actividad }} <span class="titulo">«{{ $evento->titulo }}»</span>,
                @else
                    asistió {{ $actividad }} <span class="titulo">«{{ $evento->titulo }}»</span>,
                    @if ($disertantes)
                        a cargo de {{ $disertantes }},
                    @endif
                @endif
                que se realizó el {{ $fecha($evento->fecha_inicio) }} de {{ $evento->fecha_inicio->format('H:i') }}
                a {{ $evento->fecha_fin->format('H:i') }} h en {{ $evento->lugar->nombre }},
                con una carga horaria de {{ $evento->cargaHoraria() }}.
            </p>

            @if ($evento->resolucion_numero)
                <p class="resolucion">Actividad aprobada por {{ $evento->resolucion_numero }}.</p>
            @endif
            </div>

            <table class="firmas">
                <tr>
                    <td style="text-align: left; width: 33%;">Salta, {{ $fecha(now()) }}</td>
                    <td style="width: 33%;">
                        <div class="firma">
                            {{ $evento->organizador->name }}<br>
                            Organizador/a
                        </div>
                    </td>
                    <td style="width: 33%;">
                        @if ($firma)
                            <div class="firma">
                                {{ $firma['firma_nombre'] }}<br>
                                {{ $firma['firma_cargo'] }}
                            </div>
                        @endif
                    </td>
                </tr>
            </table>

            <table class="pie">
                <tr>
                    <td style="width: 23mm;"><img src="{{ $qr }}" class="qr" alt=""></td>
                    <td>
                        Certificado N° {{ $numero }} · Código de verificación: <strong>{{ $codigo }}</strong><br>
                        Verificá este certificado en {{ $urlVerificacion }}
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>
