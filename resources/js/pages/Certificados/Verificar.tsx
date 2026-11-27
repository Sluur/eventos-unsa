import { Head, router } from '@inertiajs/react';
import { CircleAlert, CircleCheck } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface Certificado {
    numero: string;
    nombre: string;
    dni: string | null;
    caracter: string;
    evento: string;
    fecha: string;
    carga_horaria: string;
}

interface Props {
    codigo: string;
    certificado: Certificado | null;
}

export default function Verificar({ codigo, certificado }: Props) {
    const [texto, setTexto] = useState(codigo);

    const buscar = (e: FormEvent) => {
        e.preventDefault();
        if (texto.trim()) {
            router.get(`/certificados/verificar/${encodeURIComponent(texto.trim())}`);
        }
    };

    const datos = certificado
        ? [
              ['Nombre', certificado.nombre],
              ['DNI', certificado.dni ?? '-'],
              ['Carácter', certificado.caracter],
              ['Evento', certificado.evento],
              ['Fecha', certificado.fecha],
              ['Carga horaria', certificado.carga_horaria],
              ['Número', certificado.numero],
          ]
        : [];

    return (
        <>
            <Head title="Verificar certificado" />

            <div className="mx-auto flex w-full max-w-xl flex-col gap-6 px-4 py-10">
                <div className="flex flex-col gap-1">
                    <h1 className="text-2xl font-bold">Verificar certificado</h1>
                    <p className="text-muted-foreground">
                        Escribí el código que figura al pie del certificado para comprobar que es válido.
                    </p>
                </div>

                <form onSubmit={buscar} className="flex flex-col gap-2">
                    <Label htmlFor="codigo">Código de verificación</Label>
                    <div className="flex gap-2">
                        <Input
                            id="codigo"
                            value={texto}
                            onChange={(e) => setTexto(e.target.value)}
                            placeholder="Ej: 7KQ2M9XA4BZD"
                            className="uppercase"
                        />
                        <Button type="submit">Verificar</Button>
                    </div>
                </form>

                {codigo && !certificado && (
                    <Card className="py-5">
                        <CardContent className="flex items-center gap-3 px-5">
                            <CircleAlert className="size-6 shrink-0 text-destructive" />
                            <p>No encontramos un certificado con ese código.</p>
                        </CardContent>
                    </Card>
                )}

                {certificado && (
                    <Card className="py-5">
                        <CardContent className="flex flex-col gap-4 px-5">
                            <div className="flex items-center gap-3">
                                <CircleCheck className="size-6 shrink-0 text-primary" />
                                <p className="font-semibold">Certificado válido</p>
                            </div>
                            <dl className="grid gap-3 text-sm sm:grid-cols-3">
                                {datos.map(([titulo, valor]) => (
                                    <div key={titulo} className="contents">
                                        <dt className="text-muted-foreground">{titulo}</dt>
                                        <dd className="font-medium sm:col-span-2">{valor}</dd>
                                    </div>
                                ))}
                            </dl>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}
