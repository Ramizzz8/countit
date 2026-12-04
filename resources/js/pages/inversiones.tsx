import { Head, router, useForm } from '@inertiajs/react';
import { Trash2 } from 'lucide-react';
import type { FormEvent } from 'react';
import { Cifra } from '@/components/cifra';
import { Tarjeta } from '@/components/estado-vacio';
import { Velas } from '@/components/graficas/piezas';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { euros, fecha } from '@/lib/dinero';

type Posicion = {
    id: number;
    instrumento_id: number;
    simbolo: string;
    nombre: string;
    participaciones: number;
    precio: number | null;
    precio_medio: number;
    divisa: string;
    valor: number | null;
    coste: number;
    ganancia: number | null;
    ganancia_pct: number | null;
    fecha_precio: string | null;
};
type Instrumento = {
    id: number;
    simbolo: string;
    nombre: string;
    divisa: string;
    tipo: string;
};
type DatosVelas = {
    instrumento: {
        id: number;
        simbolo: string;
        nombre: string;
        divisa: string;
    };
    velas: {
        fecha: string;
        apertura: number;
        maximo: number;
        minimo: number;
        cierre: number;
    }[];
};

const precioEn = (v: number, divisa: string) =>
    new Intl.NumberFormat('es-ES', {
        style: 'currency',
        currency: divisa,
    }).format(v);
const pct = (v: number) =>
    `${v > 0 ? '+' : ''}${v.toLocaleString('es-ES', { maximumFractionDigits: 2 })} %`;

/** Inversiones: posiciones valoradas, reparto y velas del instrumento elegido. */
export default function Inversiones({
    posiciones,
    total,
    catalogo,
    elegido,
    velas,
    actualizado,
}: {
    posiciones: Posicion[];
    total: { valor: number; coste: number };
    catalogo: Instrumento[];
    elegido: number | null;
    velas: DatosVelas | null;
    actualizado: string | null;
}) {
    const ganancia = total.valor - total.coste;
    const form = useForm({
        instrumento_id: catalogo[0]?.id ?? 0,
        participaciones: '',
        precio_medio: '',
        fecha_compra: new Date().toISOString().slice(0, 10),
    });
    const anadir = (e: FormEvent) => {
        e.preventDefault();
        form.post('/posiciones', {
            preserveScroll: true,
            onSuccess: () => form.reset('participaciones', 'precio_medio'),
        });
    };
    const ver = (id: number) =>
        router.get(
            '/inversiones',
            { instrumento: id },
            {
                preserveScroll: true,
                preserveState: true,
                only: ['velas', 'elegido'],
            },
        );
    const ultima = velas?.velas.at(-1);
    const anterior = velas?.velas.at(-2);

    return (
        <>
            <Head title="Inversiones" />
            <div className="space-y-6 p-4 md:p-6">
                <h1 className="text-[26px] font-semibold tracking-tight">
                    Inversiones
                </h1>

                <div className="grid gap-6 xl:grid-cols-[360px_1fr]">
                    <Tarjeta
                        titulo="Valor total"
                        nota={
                            actualizado
                                ? `precios del ${fecha(actualizado)}`
                                : 'sin precios todavía'
                        }
                    >
                        <p className="cifra text-3xl font-semibold">
                            <Cifra centimos={total.valor} animar />
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Cifra centimos={ganancia} signo polaridad /> sobre
                            lo invertido ({euros(total.coste)})
                        </p>
                        <ul className="mt-6 space-y-3 text-sm">
                            {posiciones.map((p) => (
                                <li
                                    key={p.id}
                                    className="grid grid-cols-[minmax(0,1fr)_auto_auto] items-baseline gap-x-3"
                                >
                                    <button
                                        type="button"
                                        onClick={() => ver(p.instrumento_id)}
                                        className={`truncate text-left ${p.instrumento_id === elegido ? 'shadow-[inset_0_-1px_0_var(--linea)]' : 'hover:underline'}`}
                                    >
                                        {p.nombre}
                                    </button>
                                    <span className="text-right">
                                        {p.valor === null ? (
                                            <span className="text-muted-foreground">
                                                —
                                            </span>
                                        ) : (
                                            <Cifra centimos={p.valor} />
                                        )}
                                        <span className="cifra block text-xs text-muted-foreground">
                                            {p.ganancia_pct === null
                                                ? 'sin precio'
                                                : pct(p.ganancia_pct)}
                                        </span>
                                    </span>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label={`Borrar ${p.nombre}`}
                                        onClick={() =>
                                            confirm(
                                                `¿Borrar la posición en ${p.nombre}?`,
                                            ) &&
                                            router.delete(
                                                `/posiciones/${p.id}`,
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Trash2 className="size-4" />
                                    </Button>
                                </li>
                            ))}
                            {posiciones.length === 0 && (
                                <li className="text-muted-foreground">
                                    Aún no has añadido ninguna posición.
                                </li>
                            )}
                        </ul>
                    </Tarjeta>

                    <Tarjeta
                        titulo={
                            velas
                                ? `${velas.instrumento.nombre} · ${velas.instrumento.simbolo}`
                                : 'Precio'
                        }
                        nota="velas diarias, último año"
                    >
                        {velas && ultima ? (
                            <>
                                <p className="mb-2 flex flex-wrap items-baseline gap-3">
                                    <span className="cifra text-2xl font-semibold">
                                        {precioEn(
                                            ultima.cierre,
                                            velas.instrumento.divisa,
                                        )}
                                    </span>
                                    {anterior && (
                                        <span
                                            className={`cifra text-sm ${ultima.cierre >= anterior.cierre ? 'text-positive' : 'text-negative'}`}
                                        >
                                            {pct(
                                                Math.round(
                                                    ((ultima.cierre -
                                                        anterior.cierre) /
                                                        anterior.cierre) *
                                                        10000,
                                                ) / 100,
                                            )}{' '}
                                            hoy
                                        </span>
                                    )}
                                    <span className="text-xs text-muted-foreground">
                                        cierre del {fecha(ultima.fecha)}
                                    </span>
                                </p>
                                <Velas
                                    velas={velas.velas}
                                    divisa={velas.instrumento.divisa}
                                />
                            </>
                        ) : (
                            <p className="py-16 text-sm text-muted-foreground">
                                Todavía no hay precios guardados para este
                                instrumento.
                            </p>
                        )}
                        <div className="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-[13px] text-muted-foreground">
                            {catalogo.map((i) => (
                                <button
                                    key={i.id}
                                    type="button"
                                    onClick={() => ver(i.id)}
                                    className={
                                        i.id === elegido
                                            ? 'text-foreground shadow-[inset_0_-1px_0_var(--linea)]'
                                            : 'hover:text-foreground'
                                    }
                                >
                                    {i.simbolo}
                                </button>
                            ))}
                        </div>
                    </Tarjeta>
                </div>

                <Tarjeta titulo="Añadir una posición" nota="del catálogo">
                    <form
                        onSubmit={anadir}
                        className="grid gap-3 sm:grid-cols-[2fr_1fr_1fr_1fr_auto]"
                    >
                        <select
                            aria-label="Instrumento"
                            value={form.data.instrumento_id}
                            onChange={(e) =>
                                form.setData(
                                    'instrumento_id',
                                    Number(e.target.value),
                                )
                            }
                            className="h-9 rounded-md border bg-transparent px-2 text-sm"
                        >
                            {catalogo.map((i) => (
                                <option key={i.id} value={i.id}>
                                    {i.nombre} ({i.simbolo}, {i.divisa})
                                </option>
                            ))}
                        </select>
                        <div>
                            <Input
                                placeholder="Participaciones"
                                aria-label="Participaciones"
                                inputMode="decimal"
                                value={form.data.participaciones}
                                onChange={(e) =>
                                    form.setData(
                                        'participaciones',
                                        e.target.value,
                                    )
                                }
                                className="cifra"
                                required
                            />
                            <InputError message={form.errors.participaciones} />
                        </div>
                        <div>
                            <Input
                                placeholder="Precio medio"
                                aria-label="Precio medio de compra, en la divisa del instrumento"
                                inputMode="decimal"
                                value={form.data.precio_medio}
                                onChange={(e) =>
                                    form.setData('precio_medio', e.target.value)
                                }
                                className="cifra"
                                required
                            />
                            <InputError message={form.errors.precio_medio} />
                        </div>
                        <Input
                            type="date"
                            aria-label="Fecha de compra"
                            value={form.data.fecha_compra}
                            onChange={(e) =>
                                form.setData('fecha_compra', e.target.value)
                            }
                            className="cifra"
                            required
                        />
                        <Button type="submit" disabled={form.processing}>
                            Añadir
                        </Button>
                    </form>
                    <p className="mt-3 text-[13px] text-muted-foreground">
                        Precios de cierre diarios de Yahoo Finance; lo que
                        cotiza en dólares se pasa a euros con el cambio de
                        referencia del Banco Central Europeo. Countit no
                        recomienda ningún producto.
                    </p>
                </Tarjeta>
            </div>
        </>
    );
}
