import { Head, setLayoutProps } from '@inertiajs/react';
import { FileDown, Presentation } from 'lucide-react';
import EmptyState from '@/components/empty-state';
import EventoTarjeta, { type EventoTarjetaData } from '@/components/evento-tarjeta';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type { BreadcrumbItem } from '@/types';

interface Props {
    proximos: EventoTarjetaData[];
    pasados: EventoTarjetaData[];
    disertanteId: number;
}

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Mis eventos', href: '/mis-eventos' }];

export default function Index({ proximos, pasados, disertanteId }: Props) {
    setLayoutProps({ breadcrumbs });

    return (
        <>
            <Head title="Mis eventos" />

            <div className="flex flex-col gap-8 px-4 py-6 md:py-10">
                <PageHeader titulo="Mis eventos" descripcion="Los eventos en los que participás como disertante." />

                <section className="flex flex-col gap-4">
                    <h2 className="text-lg font-semibold">Próximos</h2>
                    {proximos.length === 0 ? (
                        <Card>
                            <EmptyState icono={Presentation} titulo="No tenés eventos próximos" />
                        </Card>
                    ) : (
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {proximos.map((evento) => (
                                <EventoTarjeta key={evento.id} evento={evento} href={`/eventos/${evento.id}`} />
                            ))}
                        </div>
                    )}
                </section>

                {pasados.length > 0 && (
                    <section className="flex flex-col gap-4">
                        <h2 className="text-lg font-semibold">Pasados</h2>
                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {pasados.map((evento) => (
                                <div key={evento.id} className="flex flex-col gap-2">
                                    <EventoTarjeta evento={evento} href={`/eventos/${evento.id}`} atenuado />
                                    {evento.estado !== 'cancelado' && (
                                        <Button variant="outline" size="sm" asChild>
                                            <a href={`/eventos/${evento.id}/disertantes/${disertanteId}/certificado`}>
                                                <FileDown />
                                                Certificado de disertante
                                            </a>
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </>
    );
}
