import { Head, router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { euros } from '@/lib/dinero';

type Cuenta = {
    id: number;
    nombre: string;
    tipo: 'corriente' | 'ahorro' | 'tarjeta';
    banco: string | null;
    ultimos4: string | null;
    movimientos: number;
    saldo: number;
};

const TIPOS = { corriente: 'Corriente', ahorro: 'Ahorro', tarjeta: 'Tarjeta' };

/** Las cuentas de la persona. Solo los 4 últimos dígitos, nunca el IBAN. */
export default function Cuentas({ cuentas }: { cuentas: Cuenta[] }) {
    const form = useForm({
        nombre: '',
        tipo: 'corriente',
        banco: '',
        ultimos4: '',
    });

    const crear = (e: FormEvent) => {
        e.preventDefault();
        form.post('/cuentas', {
            preserveScroll: true,
            onSuccess: () => form.reset(),
        });
    };

    const borrar = (c: Cuenta) => {
        if (
            confirm(
                `¿Borrar «${c.nombre}» y sus ${c.movimientos} movimientos? No se puede deshacer.`,
            )
        ) {
            router.delete(`/cuentas/${c.id}`, { preserveScroll: true });
        }
    };

    return (
        <>
            <Head title="Cuentas" />
            <div className="mx-auto w-full max-w-4xl space-y-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Cuentas
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Una por cada extracto que vayas a subir. Countit no
                        guarda tu IBAN: como mucho, los 4 últimos dígitos para
                        que las distingas.
                    </p>
                </div>

                {cuentas.length > 0 && (
                    <ul className="divide-y rounded-md border">
                        {cuentas.map((c) => (
                            <li
                                key={c.id}
                                className="flex items-center gap-4 px-4 py-3"
                            >
                                <div className="min-w-0 flex-1">
                                    <p className="font-medium">{c.nombre}</p>
                                    <p className="text-xs text-muted-foreground">
                                        {TIPOS[c.tipo]}
                                        {c.banco && ` · ${c.banco}`}
                                        {c.ultimos4 && ` · ····${c.ultimos4}`}
                                        {` · ${c.movimientos} movimientos`}
                                    </p>
                                </div>
                                <span className="font-mono tabular-nums">
                                    {euros(c.saldo)}
                                </span>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    onClick={() => borrar(c)}
                                    aria-label={`Borrar ${c.nombre}`}
                                >
                                    <Trash2 className="size-4" />
                                </Button>
                            </li>
                        ))}
                    </ul>
                )}

                <form
                    onSubmit={crear}
                    className="grid gap-4 rounded-md border p-4 sm:grid-cols-2"
                >
                    <h2 className="font-semibold sm:col-span-2">
                        Nueva cuenta
                    </h2>
                    <div className="grid gap-1.5">
                        <Label htmlFor="nombre">Nombre</Label>
                        <Input
                            id="nombre"
                            value={form.data.nombre}
                            onChange={(e) =>
                                form.setData('nombre', e.target.value)
                            }
                            placeholder="Cuenta nómina"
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
                            {Object.entries(TIPOS).map(([v, t]) => (
                                <option key={v} value={v}>
                                    {t}
                                </option>
                            ))}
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
                        />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="ultimos4">
                            Últimos 4 dígitos (opcional)
                        </Label>
                        <Input
                            id="ultimos4"
                            inputMode="numeric"
                            maxLength={4}
                            value={form.data.ultimos4}
                            onChange={(e) =>
                                form.setData('ultimos4', e.target.value)
                            }
                        />
                        <InputError message={form.errors.ultimos4} />
                    </div>
                    <div className="sm:col-span-2">
                        <Button type="submit" disabled={form.processing}>
                            Crear cuenta
                        </Button>
                    </div>
                </form>
            </div>
        </>
    );
}
