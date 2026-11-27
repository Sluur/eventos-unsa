import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import { ImageIcon, X } from 'lucide-react';
import { useEffect, useState, type FormEvent } from 'react';
import ArchivoInput from '@/components/archivo-input';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import type { BreadcrumbItem } from '@/types';

interface Props {
    evento: {
        id: number;
        titulo: string;
        descripcion: string;
        imagen_url: string | null;
    };
}

export default function EditarContenido({ evento }: Props) {
    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Eventos', href: '/eventos' },
        { title: evento.titulo, href: `/eventos/${evento.id}` },
        { title: 'Editar contenido', href: `/eventos/${evento.id}/contenido` },
    ];

    const { data, setData, post, transform, processing, errors } = useForm<{
        titulo: string;
        descripcion: string;
        imagen: File | null;
        quitar_imagen: boolean;
    }>({
        titulo: evento.titulo,
        descripcion: evento.descripcion,
        imagen: null,
        quitar_imagen: false,
    });

    const [preview, setPreview] = useState<string | null>(null);
    const [inputKey, setInputKey] = useState(0);

    useEffect(() => {
        if (!data.imagen) {
            setPreview(null);
            return;
        }
        const url = URL.createObjectURL(data.imagen);
        setPreview(url);
        return () => URL.revokeObjectURL(url);
    }, [data.imagen]);

    const imagenVisible = preview ?? (data.quitar_imagen ? null : evento.imagen_url);

    const quitarImagen = () => {
        setData({ ...data, imagen: null, quitar_imagen: true });
        setInputKey((k) => k + 1);
    };

    const guardar = (e: FormEvent) => {
        e.preventDefault();
        // con archivo hay que mandar post con _method put
        transform((datos) => ({ ...datos, _method: 'put' }));
        post(`/eventos/${evento.id}/contenido`, { forceFormData: true });
    };

    setLayoutProps({ breadcrumbs });

    return (
        <>
            <Head title={`Editar contenido - ${evento.titulo}`} />

            <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 px-4 py-6 md:py-10">
                <PageHeader
                    titulo="Editar contenido"
                    descripcion="Como disertante podés cambiar el título, la descripción y la imagen. La fecha, el lugar y el cupo los maneja el organizador."
                />

                <Card>
                    <CardContent>
                        <form onSubmit={guardar} className="flex flex-col gap-5">
                            <FormField label="Título" htmlFor="titulo" error={errors.titulo}>
                                <Input
                                    id="titulo"
                                    value={data.titulo}
                                    onChange={(e) => setData('titulo', e.target.value)}
                                    aria-invalid={!!errors.titulo}
                                />
                            </FormField>

                            <FormField label="Descripción" htmlFor="descripcion" error={errors.descripcion}>
                                <Textarea
                                    id="descripcion"
                                    rows={6}
                                    value={data.descripcion}
                                    onChange={(e) => setData('descripcion', e.target.value)}
                                    aria-invalid={!!errors.descripcion}
                                />
                            </FormField>

                            <FormField
                                label="Imagen (opcional)"
                                htmlFor="imagen"
                                error={errors.imagen}
                                ayuda="JPG, PNG o WEBP de hasta 2 MB."
                            >
                                {imagenVisible ? (
                                    <div className="relative overflow-hidden rounded-lg border">
                                        <img src={imagenVisible} alt="Imagen del evento" className="h-40 w-full object-cover" />
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="secondary"
                                            onClick={quitarImagen}
                                            className="absolute top-2 right-2"
                                        >
                                            <X />
                                            Quitar
                                        </Button>
                                    </div>
                                ) : (
                                    <div className="flex items-center gap-3 rounded-lg border border-dashed p-3 text-sm text-muted-foreground">
                                        <ImageIcon className="size-5 shrink-0" />
                                        Sin imagen
                                    </div>
                                )}
                                <ArchivoInput
                                    key={inputKey}
                                    id="imagen"
                                    accept="image/jpeg,image/png,image/webp"
                                    onChange={(archivo) => setData('imagen', archivo)}
                                    invalido={!!errors.imagen}
                                    maxMb={2}
                                />
                            </FormField>

                            <div className="flex flex-wrap gap-2 border-t pt-5">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Guardando...' : 'Guardar cambios'}
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={`/eventos/${evento.id}`}>Cancelar</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
