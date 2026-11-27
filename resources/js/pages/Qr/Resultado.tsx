import { Head, Link } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { Button } from '@/components/ui/button';

interface Props {
    ok: boolean;
    mensaje: string;
    evento: string;
}

export default function Resultado({ ok, mensaje, evento }: Props) {
    return (
        <>
            <Head title={ok ? 'Asistencia registrada' : 'No se pudo registrar'} />

            <div className="flex min-h-svh flex-col items-center gap-10 bg-background px-6 py-10">
                <AppLogo />

                <div className="flex w-full max-w-sm flex-col items-center gap-4 text-center">
                    {ok ? (
                        <CircleCheck className="size-16 text-primary" strokeWidth={1.5} />
                    ) : (
                        <CircleAlert className="size-16 text-destructive" strokeWidth={1.5} />
                    )}
                    <h1 className="text-2xl font-bold">{mensaje}</h1>
                    <p className="text-muted-foreground">{evento}</p>
                    <Button variant="outline" asChild className="mt-4">
                        <Link href="/mis-inscripciones">Ir a mis inscripciones</Link>
                    </Button>
                </div>
            </div>
        </>
    );
}
