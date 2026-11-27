import { Head, router } from '@inertiajs/react';
import { Cifra } from '@/components/cifra';
import { EstadoVacio, Tarjeta } from '@/components/estado-vacio';
import { BarrasMes, Calendario, Treemap } from '@/components/graficas/piezas';
import { SelectorPeriodo } from '@/components/selector-periodo';
import type { Periodo } from '@/components/selector-periodo';

type Props = {
    vacio: boolean;
    periodo: Periodo;
    porCategoria: { categoria: string; etiqueta: string; total: number }[];
    ano: number;
    porDia: [string, number][];
    porMes: {
        meses: string[];
        series: { etiqueta: string; datos: number[] }[];
    };
};

/** En qué se va el dinero: por categoría, cada día del año y mes a mes. */
export default function Gastos(p: Props) {
    if (p.vacio) {
        return (
            <>
                <Head title="Gastos" />
                <EstadoVacio
                    titulo="Aún no hay gastos que mirar"
                    texto="Cuando importes un extracto verás aquí en qué categorías se va tu dinero, qué días gastas más y cómo cambia cada mes."
                />
            </>
        );
    }

    const total = p.porCategoria.reduce((s, c) => s + c.total, 0);
    // El treemap usa las mismas 6 primeras categorías (y «Otros») que las barras, con los mismos colores.
    const principales = p.porMes.series.map((s) => s.etiqueta);
    const tiles = p.porCategoria.filter((c) =>
        principales.includes(c.etiqueta),
    );
    const resto = p.porCategoria
        .filter((c) => !principales.includes(c.etiqueta))
        .reduce((s, c) => s + c.total, 0);
    const items = [...tiles]
        .sort(
            (a, b) =>
                principales.indexOf(a.etiqueta) -
                principales.indexOf(b.etiqueta),
        )
        .map((c) => ({ etiqueta: c.etiqueta, total: c.total }));
    if (resto > 0) items.push({ etiqueta: 'Otros', total: resto });
    const diaMax = p.porDia.reduce<[string, number] | null>(
        (m, d) => (!m || d[1] > m[1] ? d : m),
        null,
    );

    return (
        <>
            <Head title="Gastos" />
            <div className="space-y-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="text-[26px] font-semibold tracking-tight">
                        Gastos
                    </h1>
                    <SelectorPeriodo periodo={p.periodo} />
                </div>

                <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
                    <Tarjeta titulo="Por categoría" nota="periodo elegido">
                        {items.length ? (
                            <Treemap items={items} />
                        ) : (
                            <p className="py-10 text-sm text-muted-foreground">
                                Sin gastos en este periodo.
                            </p>
                        )}
                    </Tarjeta>
                    <Tarjeta
                        titulo="El detalle"
                        nota={`${p.porCategoria.length} categorías`}
                    >
                        <ul className="space-y-2 text-sm">
                            {p.porCategoria.map((c) => (
                                <li
                                    key={c.categoria}
                                    className="flex items-baseline justify-between gap-3"
                                >
                                    <a
                                        href={`/movimientos?categoria=${c.categoria}&desde=${p.periodo.desde}&hasta=${p.periodo.hasta}`}
                                        className="truncate hover:underline"
                                    >
                                        {c.etiqueta}
                                    </a>
                                    <span className="flex items-baseline gap-3">
                                        <span className="cifra w-12 text-right text-xs text-muted-foreground">
                                            {total
                                                ? `${Math.round((c.total / total) * 100)} %`
                                                : ''}
                                        </span>
                                        <Cifra centimos={c.total} />
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-4 flex justify-between border-t pt-3 text-sm font-semibold">
                            Total <Cifra centimos={total} />
                        </p>
                    </Tarjeta>
                </div>

                <Tarjeta
                    titulo={`Cada día de ${p.ano}`}
                    nota={
                        diaMax
                            ? `día de más gasto: ${new Date(`${diaMax[0]}T12:00:00`).toLocaleDateString('es-ES', { day: 'numeric', month: 'long' })}`
                            : undefined
                    }
                >
                    <div className="mb-2 flex gap-4 text-sm">
                        {[p.ano - 1, p.ano].map((a) => (
                            <button
                                key={a}
                                type="button"
                                onClick={() =>
                                    router.get(
                                        '/gastos',
                                        { ano: a },
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                                className={`cifra pb-1 ${a === p.ano ? 'shadow-[inset_0_-1px_0_var(--linea)]' : 'text-muted-foreground'}`}
                            >
                                {a}
                            </button>
                        ))}
                    </div>
                    <div className="overflow-x-auto">
                        <div className="min-w-[760px]">
                            <Calendario ano={p.ano} datos={p.porDia} />
                        </div>
                    </div>
                </Tarjeta>

                <Tarjeta titulo="Mes a mes" nota="últimos 12 meses">
                    <BarrasMes
                        meses={p.porMes.meses}
                        series={p.porMes.series}
                    />
                </Tarjeta>
            </div>
        </>
    );
}
