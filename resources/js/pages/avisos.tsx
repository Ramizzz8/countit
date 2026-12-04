import { Head, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { Cifra } from '@/components/cifra';
import { EstadoVacio, Tarjeta } from '@/components/estado-vacio';
import { fecha, sinPartir } from '@/lib/dinero';

type Aviso = {
    id: number;
    tipo: 'subida' | 'gasto_raro' | 'euribor';
    clave: string;
    titulo: string;
    detalle: string;
};
type Suscripcion = {
    id: number;
    clave: string;
    comercio: string;
    al_mes: number;
    al_ano: number;
    proximo: string;
};

const ETIQUETA: Record<Aviso['tipo'], string> = {
    subida: 'Subida de precio',
    gasto_raro: 'Gasto raro',
    euribor: 'Hipoteca',
};

const descartar = (id: number) =>
    router.post(`/avisos/${id}/descartar`, {}, { preserveScroll: true });

/** Avisos y suscripciones detectadas en los movimientos. */
export default function Avisos({
    avisos,
    suscripciones,
}: {
    avisos: Aviso[];
    suscripciones: Suscripcion[];
}) {
    if (avisos.length === 0 && suscripciones.length === 0) {
        return (
            <>
                <Head title="Avisos" />
                <EstadoVacio
                    titulo="Sin avisos"
                    texto="Cuando Countit vea cobros que se repiten cada mes, una suscripción que sube o un gasto fuera de lo normal, te lo dirá aquí."
                />
            </>
        );
    }
    const totalMes = suscripciones.reduce((s, x) => s + x.al_mes, 0);

    return (
        <>
            <Head title="Avisos" />
            <div className="space-y-6 p-4 md:p-6">
                <h1 className="text-[26px] font-semibold tracking-tight">
                    Avisos
                </h1>
                <div className="grid gap-6 xl:grid-cols-[1fr_1fr]">
                    <Tarjeta
                        titulo="Para revisar"
                        nota={`${avisos.length} avisos`}
                    >
                        {avisos.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Nada fuera de lo normal.
                            </p>
                        ) : (
                            <ul className="divide-y divide-border/60">
                                {avisos.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex items-start gap-3 py-3"
                                    >
                                        <div className="min-w-0 flex-1">
                                            <p className="text-xs text-muted-foreground">
                                                {ETIQUETA[a.tipo]}
                                            </p>
                                            <p className="mt-0.5 font-medium">
                                                {sinPartir(a.titulo)}
                                            </p>
                                            <p className="mt-0.5 text-sm text-muted-foreground">
                                                {sinPartir(a.detalle)}
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            onClick={() => descartar(a.id)}
                                            aria-label={`Descartar: ${a.titulo}`}
                                            className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                                        >
                                            <X className="size-4" />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Tarjeta>

                    <Tarjeta
                        titulo="Suscripciones"
                        nota="cobros mensuales detectados"
                    >
                        <p className="cifra text-2xl font-semibold">
                            <Cifra centimos={totalMes} animar />{' '}
                            <span className="text-sm font-normal text-muted-foreground">
                                al mes
                            </span>
                        </p>
                        <p className="text-sm text-muted-foreground">
                            <Cifra centimos={totalMes * 12} /> al año
                        </p>
                        <table className="mt-5 w-full text-sm">
                            <thead className="text-left text-xs text-muted-foreground">
                                <tr className="border-b">
                                    <th className="py-2 font-normal">
                                        Comercio
                                    </th>
                                    <th className="py-2 text-right font-normal">
                                        Al mes
                                    </th>
                                    <th className="hidden py-2 text-right font-normal sm:table-cell">
                                        Al año
                                    </th>
                                    <th className="py-2 text-right font-normal">
                                        Próximo
                                    </th>
                                    <th className="w-8" />
                                </tr>
                            </thead>
                            <tbody>
                                {suscripciones.map((s) => (
                                    <tr
                                        key={s.id}
                                        className="h-[42px] border-b border-border/50 last:border-0"
                                    >
                                        <td>{s.comercio}</td>
                                        <td className="text-right">
                                            <Cifra centimos={s.al_mes} />
                                        </td>
                                        <td className="hidden text-right text-muted-foreground sm:table-cell">
                                            <Cifra centimos={s.al_ano} />
                                        </td>
                                        <td className="cifra text-right text-muted-foreground">
                                            {fecha(s.proximo).slice(0, 5)}
                                        </td>
                                        <td className="text-right">
                                            <button
                                                type="button"
                                                onClick={() => descartar(s.id)}
                                                aria-label={`No es una suscripción: ${s.comercio}`}
                                                className="rounded p-1 text-muted-foreground hover:bg-muted hover:text-foreground"
                                            >
                                                <X className="size-4" />
                                            </button>
                                        </td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </Tarjeta>
                </div>
            </div>
        </>
    );
}
