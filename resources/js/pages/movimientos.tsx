import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { Download, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Cifra } from '@/components/cifra';
import { EstadoVacio } from '@/components/estado-vacio';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { fecha } from '@/lib/dinero';

type Opcion = { valor: string; etiqueta: string; consumo: boolean };
type Movimiento = {
    id: number;
    fecha: string;
    cuenta: string;
    concepto: string;
    categoria: string;
    categoria_por: 'regla' | 'persona' | 'ninguna';
    importe: number;
    nota: string | null;
};
type Pagina = {
    data: Movimiento[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
    from: number | null;
    to: number | null;
};
type Filtros = Partial<
    Record<
        'q' | 'cuenta' | 'categoria' | 'desde' | 'hasta' | 'min' | 'max',
        string
    >
>;
type Sugerencia = { texto: string; categoria: string; cuantos: number };

export default function Movimientos({
    vacio,
    movimientos,
    filtros,
    cuentas,
    categorias,
}: {
    vacio: boolean;
    movimientos: Pagina;
    filtros: Filtros;
    cuentas: { id: number; nombre: string }[];
    categorias: Opcion[];
}) {
    const [f, setF] = useState<Filtros>(filtros);
    const [nuevo, setNuevo] = useState(false);
    // En móvil los filtros se pliegan: solo se ve el buscador hasta pedirlos.
    const [masFiltros, setMasFiltros] = useState(false);
    const sugerencia = (
        usePage().props as { flash?: { sugerencia?: Sugerencia | null } }
    ).flash?.sugerencia;
    const etiqueta = (v: string) =>
        categorias.find((c) => c.valor === v)?.etiqueta ?? v;

    if (vacio) {
        return (
            <>
                <Head title="Movimientos" />
                <EstadoVacio
                    titulo="Aún no hay movimientos"
                    texto="Importa un extracto de tu banco para ver aquí cada cargo y cada ingreso, con su categoría."
                />
            </>
        );
    }

    const filtrar = (e?: FormEvent) => {
        e?.preventDefault();
        const limpios = Object.fromEntries(
            Object.entries(f).filter(([, v]) => v !== '' && v != null),
        );
        router.get('/movimientos', limpios, {
            preserveState: true,
            preserveScroll: true,
        });
    };
    const query = new URLSearchParams(
        Object.entries(filtros).filter(([, v]) => v) as [string, string][],
    ).toString();

    return (
        <>
            <Head title="Movimientos" />
            <div className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-[26px] font-semibold tracking-tight">
                        Movimientos
                    </h1>
                    <div className="flex gap-2">
                        <Button
                            variant="outline"
                            onClick={() => setNuevo(!nuevo)}
                        >
                            <Plus className="size-4" />
                            Añadir uno
                        </Button>
                        <Button variant="outline" asChild>
                            <a
                                href={`/movimientos/exportar${query ? `?${query}` : ''}`}
                            >
                                <Download className="size-4" />
                                Exportar CSV
                            </a>
                        </Button>
                    </div>
                </div>

                {sugerencia && (
                    <div className="flex flex-wrap items-center gap-3 rounded-md border border-[var(--linea)] bg-card p-3 text-sm">
                        <span>
                            Hay {sugerencia.cuantos} movimientos más con «
                            <code className="font-mono">
                                {sugerencia.texto}
                            </code>
                            ». ¿Ponerlos también en{' '}
                            {etiqueta(sugerencia.categoria)} y recordarlo para
                            los próximos?
                        </span>
                        <Button
                            size="sm"
                            onClick={() =>
                                router.post(
                                    '/reglas',
                                    {
                                        texto: sugerencia.texto,
                                        categoria: sugerencia.categoria,
                                        aplicar: true,
                                    },
                                    { preserveScroll: true },
                                )
                            }
                        >
                            Sí, crear la regla
                        </Button>
                    </div>
                )}

                {nuevo && (
                    <NuevoMovimiento
                        cuentas={cuentas}
                        categorias={categorias}
                        alTerminar={() => setNuevo(false)}
                    />
                )}

                <form onSubmit={filtrar} className="flex flex-wrap gap-2">
                    <Input
                        type="search"
                        placeholder="Buscar en el concepto"
                        aria-label="Buscar en el concepto"
                        value={f.q ?? ''}
                        onChange={(e) => setF({ ...f, q: e.target.value })}
                        className="min-w-0 flex-1 basis-56"
                    />
                    <Button
                        type="button"
                        variant="outline"
                        className="md:hidden"
                        aria-expanded={masFiltros}
                        onClick={() => setMasFiltros(!masFiltros)}
                    >
                        Filtros
                    </Button>
                    <div
                        className={`${masFiltros ? 'grid' : 'hidden'} w-full grid-cols-2 gap-2 md:contents`}
                    >
                        <select
                            aria-label="Cuenta"
                            value={f.cuenta ?? ''}
                            onChange={(e) =>
                                setF({ ...f, cuenta: e.target.value })
                            }
                            className="col-span-2 h-9 min-w-0 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="">Todas las cuentas</option>
                            {cuentas.map((c) => (
                                <option key={c.id} value={c.id}>
                                    {c.nombre}
                                </option>
                            ))}
                        </select>
                        <select
                            aria-label="Categoría"
                            value={f.categoria ?? ''}
                            onChange={(e) =>
                                setF({ ...f, categoria: e.target.value })
                            }
                            className="col-span-2 h-9 min-w-0 rounded-md border bg-background px-2 text-sm"
                        >
                            <option value="">Todas las categorías</option>
                            {categorias.map((c) => (
                                <option key={c.valor} value={c.valor}>
                                    {c.etiqueta}
                                </option>
                            ))}
                        </select>
                        <Input
                            type="date"
                            aria-label="Desde"
                            value={f.desde ?? ''}
                            onChange={(e) =>
                                setF({ ...f, desde: e.target.value })
                            }
                            className="cifra min-w-0 md:w-40"
                        />
                        <Input
                            type="date"
                            aria-label="Hasta"
                            value={f.hasta ?? ''}
                            onChange={(e) =>
                                setF({ ...f, hasta: e.target.value })
                            }
                            className="cifra min-w-0 md:w-40"
                        />
                        <Input
                            inputMode="decimal"
                            placeholder="Gasto mín. €"
                            aria-label="Gasto mínimo en euros"
                            value={f.min ?? ''}
                            onChange={(e) =>
                                setF({ ...f, min: e.target.value })
                            }
                            className="cifra min-w-0 md:w-32"
                        />
                        <Input
                            inputMode="decimal"
                            placeholder="Gasto máx. €"
                            aria-label="Gasto máximo en euros"
                            value={f.max ?? ''}
                            onChange={(e) =>
                                setF({ ...f, max: e.target.value })
                            }
                            className="cifra min-w-0 md:w-32"
                        />
                    </div>
                    <Button
                        type="submit"
                        className={
                            masFiltros
                                ? 'w-full md:w-auto'
                                : 'hidden md:inline-flex'
                        }
                    >
                        Filtrar
                    </Button>
                </form>

                <ul className="divide-y divide-border/60 rounded-md bg-card md:hidden">
                    {movimientos.data.map((m) => (
                        <li key={m.id} className="space-y-2 px-4 py-3 text-sm">
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <p className="break-words">{m.concepto}</p>
                                    <p className="text-xs text-muted-foreground">
                                        <span className="cifra">
                                            {fecha(m.fecha)}
                                        </span>{' '}
                                        · {m.cuenta}
                                    </p>
                                </div>
                                <Cifra
                                    centimos={m.importe}
                                    signo
                                    className={
                                        m.importe > 0 ? 'text-positive' : ''
                                    }
                                />
                            </div>
                            <div className="flex items-center gap-2">
                                <SelectorCategoria
                                    m={m}
                                    categorias={categorias}
                                />
                                <BotonBorrar m={m} />
                            </div>
                        </li>
                    ))}
                    {movimientos.data.length === 0 && (
                        <li className="p-4 text-sm text-muted-foreground">
                            Ningún movimiento con estos filtros.
                        </li>
                    )}
                </ul>

                <div className="hidden overflow-x-auto rounded-md bg-card md:block">
                    <table className="w-full text-sm">
                        <thead className="text-left text-xs text-muted-foreground">
                            <tr className="border-b">
                                <th className="px-4 py-2.5 font-normal">
                                    Fecha
                                </th>
                                <th className="px-4 py-2.5 font-normal">
                                    Concepto
                                </th>
                                <th className="px-4 py-2.5 font-normal">
                                    Categoría
                                </th>
                                <th className="px-4 py-2.5 text-right font-normal">
                                    Importe
                                </th>
                                <th className="w-10" />
                            </tr>
                        </thead>
                        <tbody>
                            {movimientos.data.map((m) => (
                                <tr
                                    key={m.id}
                                    className="h-[42px] border-b border-border/50 last:border-0"
                                >
                                    <td className="cifra px-4 whitespace-nowrap text-muted-foreground">
                                        {fecha(m.fecha)}
                                    </td>
                                    <td className="max-w-md px-4">
                                        <span className="block truncate">
                                            {m.concepto}
                                        </span>
                                        <span className="block text-xs text-muted-foreground">
                                            {m.cuenta}
                                        </span>
                                    </td>
                                    <td className="px-4">
                                        <SelectorCategoria
                                            m={m}
                                            categorias={categorias}
                                        />
                                    </td>
                                    <td className="px-4 text-right">
                                        <Cifra
                                            centimos={m.importe}
                                            signo
                                            className={
                                                m.importe > 0
                                                    ? 'text-positive'
                                                    : ''
                                            }
                                        />
                                    </td>
                                    <td className="pr-2">
                                        <BotonBorrar m={m} />
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>
                    {movimientos.data.length === 0 && (
                        <p className="p-6 text-sm text-muted-foreground">
                            Ningún movimiento con estos filtros.
                        </p>
                    )}
                </div>

                <nav
                    className="flex flex-wrap items-center gap-1 text-sm"
                    aria-label="Páginas"
                >
                    <span className="mr-3 text-muted-foreground">
                        {movimientos.from ?? 0}–{movimientos.to ?? 0} de{' '}
                        {movimientos.total}
                    </span>
                    {movimientos.links.map((l, i) =>
                        l.url ? (
                            <Link
                                key={i}
                                href={l.url}
                                preserveScroll
                                className={`cifra px-2 py-1 ${l.active ? 'shadow-[inset_0_-1px_0_var(--linea)]' : 'text-muted-foreground hover:text-foreground'}`}
                            >
                                {l.label
                                    .replace('&laquo;', '«')
                                    .replace('&raquo;', '»')
                                    .replace('Previous', 'Anterior')
                                    .replace('Next', 'Siguiente')}
                            </Link>
                        ) : null,
                    )}
                </nav>
            </div>
        </>
    );
}

function SelectorCategoria({
    m,
    categorias,
}: {
    m: Movimiento;
    categorias: Opcion[];
}) {
    return (
        <select
            aria-label={`Categoría de ${m.concepto}`}
            value={m.categoria}
            onChange={(e) =>
                router.patch(
                    `/movimientos/${m.id}`,
                    { categoria: e.target.value },
                    { preserveScroll: true, preserveState: true },
                )
            }
            className={`h-8 w-full max-w-56 min-w-0 rounded-md border bg-card px-2 text-sm ${m.categoria === 'sin_categoria' ? 'border-warning/60 text-warning' : ''}`}
        >
            {categorias.map((c) => (
                <option key={c.valor} value={c.valor}>
                    {c.etiqueta}
                </option>
            ))}
        </select>
    );
}

function BotonBorrar({ m }: { m: Movimiento }) {
    return (
        <Button
            variant="ghost"
            size="icon"
            className="ml-auto shrink-0"
            aria-label={`Borrar ${m.concepto}`}
            onClick={() => {
                if (confirm(`¿Borrar «${m.concepto}»?`)) {
                    router.delete(`/movimientos/${m.id}`, {
                        preserveScroll: true,
                    });
                }
            }}
        >
            <Trash2 className="size-4" />
        </Button>
    );
}

function NuevoMovimiento({
    cuentas,
    categorias,
    alTerminar,
}: {
    cuentas: { id: number; nombre: string }[];
    categorias: Opcion[];
    alTerminar: () => void;
}) {
    const form = useForm({
        cuenta_id: cuentas[0]?.id ?? 0,
        fecha: new Date().toISOString().slice(0, 10),
        concepto: '',
        importe: '',
        categoria: '',
    });
    const enviar = (e: FormEvent) => {
        e.preventDefault();
        form.post('/movimientos', {
            preserveScroll: true,
            onSuccess: alTerminar,
        });
    };

    return (
        <form
            onSubmit={enviar}
            className="grid gap-3 rounded-md bg-card p-4 sm:grid-cols-[1fr_auto_2fr_auto_1fr_auto]"
        >
            <select
                aria-label="Cuenta"
                value={form.data.cuenta_id}
                onChange={(e) =>
                    form.setData('cuenta_id', Number(e.target.value))
                }
                className="h-9 rounded-md border bg-transparent px-2 text-sm"
            >
                {cuentas.map((c) => (
                    <option key={c.id} value={c.id}>
                        {c.nombre}
                    </option>
                ))}
            </select>
            <Input
                type="date"
                aria-label="Fecha"
                value={form.data.fecha}
                onChange={(e) => form.setData('fecha', e.target.value)}
                className="cifra"
                required
            />
            <div>
                <Input
                    placeholder="Concepto"
                    aria-label="Concepto"
                    value={form.data.concepto}
                    onChange={(e) => form.setData('concepto', e.target.value)}
                    required
                />
                <InputError message={form.errors.concepto} />
            </div>
            <div>
                <Input
                    placeholder="-12,50"
                    aria-label="Importe (negativo si es gasto)"
                    inputMode="decimal"
                    value={form.data.importe}
                    onChange={(e) => form.setData('importe', e.target.value)}
                    className="cifra w-28"
                    required
                />
                <InputError message={form.errors.importe} />
            </div>
            <select
                aria-label="Categoría"
                value={form.data.categoria}
                onChange={(e) => form.setData('categoria', e.target.value)}
                className="h-9 rounded-md border bg-transparent px-2 text-sm"
            >
                <option value="">Automática (por reglas)</option>
                {categorias.map((c) => (
                    <option key={c.valor} value={c.valor}>
                        {c.etiqueta}
                    </option>
                ))}
            </select>
            <Button type="submit" disabled={form.processing}>
                Guardar
            </Button>
        </form>
    );
}
