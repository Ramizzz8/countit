import { Head, Link, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

/** Dos pasos tras registrarse: crear la primera cuenta y subir el primer extracto. */
export default function Bienvenida({
    paso,
    nombre,
}: {
    paso: 1 | 2;
    nombre: string;
}) {
    const form = useForm({
        nombre: 'Cuenta nómina',
        tipo: 'corriente',
        banco: '',
        ultimos4: '',
    });
    const crear = (e: FormEvent) => {
        e.preventDefault();
        form.post('/cuentas', { onSuccess: () => router.reload() });
    };

    return (
        <>
            <Head title="Bienvenida" />
            <div className="mx-auto w-full max-w-xl space-y-8 p-4 py-10 md:p-6">
                <div>
                    <p className="cifra text-sm text-muted-foreground">
                        Paso {paso} de 2
                    </p>
                    <h1 className="mt-1 text-[26px] font-semibold tracking-tight">
                        {paso === 1
                            ? `Hola, ${nombre}. Empecemos por tu cuenta.`
                            : 'Ahora, tu primer extracto.'}
                    </h1>
                    <p className="mt-2 text-sm text-muted-foreground">
                        {paso === 1
                            ? 'Crea una cuenta por cada extracto que vayas a subir: la de la nómina, la de ahorro, la tarjeta… Solo un nombre; nunca te pediremos el IBAN.'
                            : 'Entra en la web de tu banco, descarga los movimientos de los últimos meses en CSV o Excel y súbelos. Countit los categoriza solo y el archivo se borra en cuanto se lee.'}
                    </p>
                </div>

                {paso === 1 ? (
                    <form
                        onSubmit={crear}
                        className="grid gap-4 rounded-md bg-card p-5"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="nombre">Nombre de la cuenta</Label>
                            <Input
                                id="nombre"
                                value={form.data.nombre}
                                onChange={(e) =>
                                    form.setData('nombre', e.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.nombre} />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="tipo">Tipo</Label>
                            <select
                                id="tipo"
                                value={form.data.tipo}
                                onChange={(e) =>
                                    form.setData('tipo', e.target.value)
                                }
                                className="h-9 rounded-md border bg-transparent px-3 text-sm"
                            >
                                <option value="corriente">Corriente</option>
                                <option value="ahorro">Ahorro</option>
                                <option value="tarjeta">
                                    Tarjeta de crédito
                                </option>
                            </select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="banco">Banco (opcional)</Label>
                            <Input
                                id="banco"
                                value={form.data.banco}
                                onChange={(e) =>
                                    form.setData('banco', e.target.value)
                                }
                                placeholder="BBVA, CaixaBank, ING…"
                            />
                        </div>
                        <Button type="submit" disabled={form.processing}>
                            Crear y seguir
                        </Button>
                    </form>
                ) : (
                    <div className="flex flex-wrap gap-3">
                        <Button asChild>
                            <Link href="/importar">Subir un extracto</Link>
                        </Button>
                        <Button
                            variant="outline"
                            onClick={() => router.post('/bienvenida/terminar')}
                        >
                            Lo hago luego
                        </Button>
                    </div>
                )}
            </div>
        </>
    );
}
