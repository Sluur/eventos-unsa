import { Head, Link, usePoll } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { capitalizar, formatearDia, formatearHora, horario } from '@/lib/fechas';

interface Props {
    evento: {
        id: number;
        titulo: string;
        fecha_inicio: string;
        fecha_fin: string;
        lugar: { id: number; nombre: string };
    };
    abierta: boolean;
    desde: string;
    terminado: boolean;
    qr: string | null;
    presentes: { presentes: number; total: number };
}

export default function Proyectar({ evento, abierta, desde, terminado, qr, presentes }: Props) {
    // el qr vence a los 90 segundos, se renueva cada 30
    usePoll(30000, { only: ['abierta', 'terminado', 'qr', 'presentes'] });

    return (
        <>
            <Head title={`QR - ${evento.titulo}`} />

            <div className="flex min-h-svh flex-col bg-background px-6 py-6">
                <div className="flex items-center justify-between gap-4">
                    <AppLogo />
                    <Link
                        href={`/eventos/${evento.id}`}
                        className="inline-flex items-center gap-1 text-sm text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="size-4" />
                        Volver al evento
                    </Link>
                </div>

                <div className="flex flex-1 flex-col items-center justify-center gap-6 py-6 text-center">
                    <div className="flex flex-col gap-1">
                        <h1 className="text-3xl font-bold md:text-5xl">{evento.titulo}</h1>
                        <p className="text-lg text-muted-foreground md:text-xl">
                            {capitalizar(formatearDia(evento.fecha_inicio))}, de {horario(evento.fecha_inicio, evento.fecha_fin)} h ·{' '}
                            {evento.lugar.nombre}
                        </p>
                    </div>

                    {abierta && qr ? (
                        <>
                            <div
                                className="w-full max-w-md rounded-xl bg-white p-4 [&_svg]:h-auto [&_svg]:w-full"
                                dangerouslySetInnerHTML={{ __html: qr }}
                            />
                            <p className="text-2xl font-semibold md:text-3xl">Escaneá con la cámara de tu celular</p>
                        </>
                    ) : (
                        <p className="max-w-xl rounded-lg bg-muted px-6 py-4 text-xl text-muted-foreground">
                            {terminado
                                ? 'La toma de asistencia de este evento ya cerró.'
                                : `La asistencia con QR se habilita el ${formatearDia(desde)} a las ${formatearHora(desde)} h.`}
                        </p>
                    )}

                    <p className="text-xl tabular-nums md:text-2xl">
                        <span className="font-bold">{presentes.presentes}</span> de {presentes.total} presentes
                    </p>
                </div>
            </div>
        </>
    );
}
