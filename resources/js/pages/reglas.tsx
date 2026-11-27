import { Head, router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Opcion = { valor: string; etiqueta: string; consumo: boolean };
type Regla = { id: number; texto: string; categoria: string };

/** Reglas propias y reglas de partida. Las propias van siempre antes. */
export default function Reglas({
    reglas,
    partida,
    categorias,
}: {
    reglas: Regla[];
    partida: Record<string, string[]>;
    categorias: Opcion[];
}) {
    const etiqueta = (v: string) =>
        categorias.find((c) => c.valor === v)?.etiqueta ?? v;
    const form = useForm({
        texto: '',
        categoria: 'alimentacion',
        aplicar: true,
    });
    const crear = (e: FormEvent) => {
        e.preventDefault();
        form.post('/reglas', {
            preserveScroll: true,
            onSuccess: () => form.reset('texto'),
        });
    };

    return (
        <>
            <Head title="Reglas" />
            <div className="mx-auto w-full max-w-4xl space-y-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Reglas de categorías
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Si el concepto de un movimiento contiene el texto, se le
                        pone la categoría. Tus reglas van antes que las de
                        partida, y nunca cambian lo que categorizaste a mano.
                    </p>
                </div>

                <form
                    onSubmit={crear}
                    className="grid gap-4 rounded-md border p-4 sm:grid-cols-[1fr_1fr_auto]"
                >
                    <div className="grid gap-1.5">
                        <Label htmlFor="texto">Si el concepto contiene</Label>
                        <Input
                            id="texto"
                            value={form.data.texto}
                            onChange={(e) =>
                                form.setData('texto', e.target.value)
                            }
                            placeholder="BAR PEPE"
                            required
                        />
                        <InputError message={form.errors.texto} />
                    </div>
                    <div className="grid gap-1.5">
                        <Label htmlFor="categoria">Categoría</Label>
                        <select
                            id="categoria"
                            value={form.data.categoria}
                            onChange={(e) =>
                                form.setData('categoria', e.target.value)
                            }
                            className="h-9 rounded-md border bg-transparent px-3 text-sm"
                        >
                            {categorias.map((c) => (
                                <option key={c.valor} value={c.valor}>
                                    {c.etiqueta}
                                </option>
                            ))}
                        </select>
                    </div>
                    <div className="flex items-end">
                        <Button type="submit" disabled={form.processing}>
                            Crear y aplicar
                        </Button>
                    </div>
                </form>

                <section className="space-y-2">
                    <h2 className="font-semibold">Tus reglas</h2>
                    {reglas.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            Aún no tienes. Se crean aquí o al corregir la
                            categoría de un movimiento.
                        </p>
                    ) : (
                        <ul className="divide-y rounded-md border text-sm">
                            {reglas.map((r) => (
                                <li
                                    key={r.id}
                                    className="flex items-center gap-3 px-4 py-2"
                                >
                                    <code className="font-mono">{r.texto}</code>
                                    <span className="text-muted-foreground">
                                        →
                                    </span>
                                    <select
                                        aria-label={`Categoría de ${r.texto}`}
                                        value={r.categoria}
                                        onChange={(e) =>
                                            router.patch(
                                                `/reglas/${r.id}`,
                                                { categoria: e.target.value },
                                                { preserveScroll: true },
                                            )
                                        }
                                        className="h-8 flex-1 rounded-md border bg-transparent px-2"
                                    >
                                        {categorias.map((c) => (
                                            <option
                                                key={c.valor}
                                                value={c.valor}
                                            >
                                                {c.etiqueta}
                                            </option>
                                        ))}
                                    </select>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Borrar la regla ${r.texto}`}
                                        onClick={() =>
                                            router.delete(`/reglas/${r.id}`, {
                                                preserveScroll: true,
                                            })
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>

                <section className="space-y-2">
                    <h2 className="font-semibold">Reglas de partida</h2>
                    <dl className="grid gap-3 text-sm sm:grid-cols-2">
                        {Object.entries(partida).map(([cat, textos]) => (
                            <div key={cat} className="rounded-md border p-3">
                                <dt className="font-medium">{etiqueta(cat)}</dt>
                                <dd className="mt-1 font-mono text-xs text-muted-foreground">
                                    {textos.join(' · ')}
                                </dd>
                            </div>
                        ))}
                    </dl>
                </section>
            </div>
        </>
    );
}
