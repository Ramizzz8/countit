import { Head, Link } from '@inertiajs/react';
import { Cifra } from '@/components/cifra';
import { EstadoVacio, Tarjeta } from '@/components/estado-vacio';
import { AreaPatrimonio, Sankey } from '@/components/graficas/piezas';
import { SelectorPeriodo } from '@/components/selector-periodo';
import type { Periodo } from '@/components/selector-periodo';
import { fecha } from '@/lib/dinero';

type Props = {
    vacio: boolean;
    periodo: Periodo;
    patrimonio: {
        actual: number;
        variacion30: number;
        serie: { fecha: string; neto: number }[];
    };
    cuentas: { id: number; nombre: string; tipo: string; saldo: number }[];
    flujo: {
        nodos: { nombre: string }[];
        enlaces: { origen: string; destino: string; valor: number }[];
        ingresos: number;
        gastos: number;
        ahorro: number;
    };
    tasaAhorro: number | null;
    avisos: { id: number; tipo: string; titulo: string; detalle: string }[];
    gastoMes: { actual: number; media: number; meses: number };
    ultimos: {
        id: number;
        fecha: string;
        concepto: string;
        categoria: string;
        importe: number;
    }[];
};

const TIPOS: Record<string, string> = {
    corriente: 'Corriente',
    ahorro: 'Ahorro',
    tarjeta: 'Tarjeta',
};
const nombrePeriodo = (p: Periodo) =>
    ({
        anterior: 'Mes pasado',
        mes: 'Este mes',
        trimestre: 'Últimos 3 meses',
        ano: 'Últimos 12 meses',
    })[p.tipo] ?? `Del ${fecha(p.desde)} al ${fecha(p.hasta)}`;

export default function Resumen(p: Props) {
    if (p.vacio) {
        return (
            <>
                <Head title="Resumen" />
                <EstadoVacio
                    titulo="Aún no hay movimientos"
                    texto="Sube el extracto de tu banco (CSV o Excel) y aquí verás tu patrimonio, a dónde va tu dinero y cómo va el mes."
                />
            </>
        );
    }

    const diferencia = p.gastoMes.actual - p.gastoMes.media;

    return (
        <>
            <Head title="Resumen" />
            <div className="grid gap-6 p-4 md:p-6 xl:grid-cols-[306px_1fr]">
                <aside className="space-y-6">
                    <Tarjeta titulo="Patrimonio neto" nota="hoy">
                        <p className="cifra text-3xl font-semibold">
                            <Cifra centimos={p.patrimonio.actual} />
                        </p>
                        <p className="mt-1 text-sm text-muted-foreground">
                            <Cifra
                                centimos={p.patrimonio.variacion30}
                                signo
                                polaridad
                            />{' '}
                            en 30 días
                        </p>
                        <ul className="mt-6 space-y-2 text-sm">
                            {p.cuentas.map((c) => (
                                <li
                                    key={c.id}
                                    className="flex items-baseline justify-between gap-3"
                                >
                                    <span className="min-w-0">
                                        <span className="block truncate">
                                            {c.nombre}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            {TIPOS[c.tipo]}
                                        </span>
                                    </span>
                                    <Cifra centimos={c.saldo} />
                                </li>
                            ))}
                        </ul>
                        <Link
                            href="/cuentas"
                            className="mt-4 inline-block text-xs text-muted-foreground underline"
                        >
                            Gestionar cuentas
                        </Link>
                    </Tarjeta>

                    <Tarjeta titulo="Gasto de este mes" nota="consumo">
                        <p className="cifra text-2xl font-semibold">
                            <Cifra centimos={p.gastoMes.actual} />
                        </p>
                        {p.gastoMes.meses > 0 && (
                            <>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Media de los {p.gastoMes.meses} meses
                                    anteriores:{' '}
                                    <Cifra centimos={p.gastoMes.media} />
                                </p>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    <Cifra centimos={Math.abs(diferencia)} />{' '}
                                    {diferencia > 0
                                        ? 'más que la media'
                                        : 'menos que la media, de momento'}
                                </p>
                            </>
                        )}
                    </Tarjeta>

                    {p.avisos.length > 0 && (
                        <Tarjeta titulo="Avisos" nota="lo último">
                            <ul className="space-y-3 text-sm">
                                {p.avisos.map((a) => (
                                    <li key={a.id}>
                                        <p className="font-medium">
                                            {a.titulo}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {a.detalle}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                            <Link
                                href="/avisos"
                                className="mt-3 inline-block text-xs text-muted-foreground underline"
                            >
                                Ver todos y las suscripciones
                            </Link>
                        </Tarjeta>
                    )}
                </aside>

                <div className="min-w-0 space-y-6">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-[26px] font-semibold tracking-tight">
                            Resumen
                        </h1>
                        <SelectorPeriodo periodo={p.periodo} />
                    </div>

                    <Tarjeta
                        titulo="A dónde ha ido tu dinero"
                        nota={nombrePeriodo(p.periodo)}
                    >
                        <dl className="mb-4 grid grid-cols-2 gap-4 text-sm sm:grid-cols-4">
                            <Dato titulo="Ingresos">
                                <Cifra centimos={p.flujo.ingresos} />
                            </Dato>
                            <Dato titulo="Gastos">
                                <Cifra centimos={-p.flujo.gastos} />
                            </Dato>
                            <Dato
                                titulo={
                                    p.flujo.ahorro >= 0 ? 'Ahorro' : 'Déficit'
                                }
                            >
                                <Cifra
                                    centimos={p.flujo.ahorro}
                                    signo
                                    polaridad
                                />
                            </Dato>
                            <Dato titulo="Tasa de ahorro">
                                <span className="cifra">
                                    {p.tasaAhorro === null
                                        ? '—'
                                        : `${p.tasaAhorro.toLocaleString('es-ES')} %`}
                                </span>
                            </Dato>
                        </dl>
                        {p.flujo.enlaces.length > 0 ? (
                            <Sankey
                                nodos={p.flujo.nodos}
                                enlaces={p.flujo.enlaces}
                            />
                        ) : (
                            <p className="py-10 text-sm text-muted-foreground">
                                No hay movimientos en este periodo.
                            </p>
                        )}
                    </Tarjeta>

                    <div className="grid gap-6 2xl:grid-cols-[1fr_420px]">
                        <Tarjeta
                            titulo="Patrimonio neto"
                            nota="últimos 12 meses"
                        >
                            <AreaPatrimonio serie={p.patrimonio.serie} />
                        </Tarjeta>
                        <Tarjeta titulo="Últimos movimientos">
                            <ul className="divide-y divide-border/60 text-sm">
                                {p.ultimos.map((m) => (
                                    <li
                                        key={m.id}
                                        className="flex items-baseline justify-between gap-3 py-2"
                                    >
                                        <span className="min-w-0">
                                            <span className="block truncate">
                                                {m.concepto}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {m.categoria}
                                            </span>
                                        </span>
                                        <span className="text-right">
                                            <Cifra
                                                centimos={m.importe}
                                                signo
                                                className={
                                                    m.importe > 0
                                                        ? 'text-positive'
                                                        : ''
                                                }
                                            />
                                            <span className="cifra block text-xs text-muted-foreground">
                                                {fecha(m.fecha)}
                                            </span>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                            <Link
                                href="/movimientos"
                                className="mt-3 inline-block text-xs text-muted-foreground underline"
                            >
                                Ver todos
                            </Link>
                        </Tarjeta>
                    </div>
                </div>
            </div>
        </>
    );
}

function Dato({
    titulo,
    children,
}: {
    titulo: string;
    children: React.ReactNode;
}) {
    return (
        <div>
            <dt className="text-xs text-muted-foreground">{titulo}</dt>
            <dd className="mt-1 text-lg font-semibold">{children}</dd>
        </div>
    );
}
