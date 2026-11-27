import { Head, Link, setLayoutProps, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Disertantes', href: '/disertantes' },
    { title: 'Nuevo', href: '/disertantes/create' },
];

export default function Create() {
    const { data, setData, post, processing, errors } = useForm({
        nombre: '',
        apellido: '',
        email: '',
        biografia: '',
        acceso: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/disertantes');
    };

    setLayoutProps({ breadcrumbs });

    return (
        <>
            <Head title="Nuevo disertante" />

            <div className="mx-auto flex w-full max-w-2xl flex-col gap-6 px-4 py-6 md:py-10">
                <PageHeader titulo="Nuevo disertante" />

                <Card>
                    <CardContent>
                        <form onSubmit={submit} className="flex flex-col gap-5">
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField label="Nombre" htmlFor="nombre" error={errors.nombre}>
                                    <Input
                                        id="nombre"
                                        value={data.nombre}
                                        onChange={(e) => setData('nombre', e.target.value)}
                                        aria-invalid={!!errors.nombre}
                                    />
                                </FormField>

                                <FormField label="Apellido" htmlFor="apellido" error={errors.apellido}>
                                    <Input
                                        id="apellido"
                                        value={data.apellido}
                                        onChange={(e) => setData('apellido', e.target.value)}
                                        aria-invalid={!!errors.apellido}
                                    />
                                </FormField>
                            </div>

                            <FormField label="Email" htmlFor="email" error={errors.email}>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) => setData('email', e.target.value)}
                                    aria-invalid={!!errors.email}
                                />
                            </FormField>

                            <FormField label="Biografía" htmlFor="biografia" error={errors.biografia}>
                                <Textarea
                                    id="biografia"
                                    rows={4}
                                    value={data.biografia}
                                    onChange={(e) => setData('biografia', e.target.value)}
                                    aria-invalid={!!errors.biografia}
                                />
                            </FormField>

                            <div className="flex items-start gap-3">
                                <Checkbox
                                    id="acceso"
                                    checked={data.acceso}
                                    onCheckedChange={(v) => setData('acceso', v === true)}
                                />
                                <div className="grid gap-1">
                                    <Label htmlFor="acceso">Darle acceso al sistema</Label>
                                    <p className="text-xs text-muted-foreground">
                                        Le llega un mail para crear su contraseña. Puede editar la descripción de sus eventos, subir materiales y
                                        tomar asistencia.
                                    </p>
                                    <InputError message={errors.acceso} />
                                </div>
                            </div>

                            <div className="flex gap-2">
                                <Button type="submit" disabled={processing}>
                                    {processing ? 'Guardando...' : 'Guardar'}
                                </Button>
                                <Button variant="outline" asChild>
                                    <Link href="/disertantes">Cancelar</Link>
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}
