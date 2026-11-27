import { Head, router, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Cifra } from '@/components/cifra';
import { Tarjeta } from '@/components/estado-vacio';
import { Lineas } from '@/components/graficas/piezas';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Hipoteca = {
    capital_pendiente_centimos: number;
    valor_vivienda_centimos: number | null;
    anos_restantes: number;
    diferencial: number;
    mes_revision: number;
};
type Comparacion = {
    euribor_anterior: number;
    euribor_ultimo: number;
    cuota_actual: number;
    cuota_nueva: number;
    diferencia_mes: number;
    diferencia_ano: number;
    fecha_dato: string;
    proxima_revision: string;
};

const MESES = [
    'enero',
    'febrero',
    'marzo',
    'abril',
    'mayo',
    'junio',
    'julio',
    'agosto',
    'septiembre',
    'octubre',
    'noviembre',
    'diciembre',
];
const mes = (ym: string) =>
    `${MESES[Number(ym.slice(5)) - 1]} de ${ym.slice(0, 4)}`;
const pct = (v: number) =>
    `${v.toLocaleString('es-ES', { minimumFractionDigits: 2, maximumFractionDigits: 3 })} %`;
const eurosTexto = (c: number | null) =>
    c === null
        ? ''
        : (c / 100).toLocaleString('es-ES', { maximumFractionDigits: 2 });

/** Hipoteca variable y Euríbor: cuánto cambia tu cuota en la próxima revisión. */
export default function PaginaHipoteca({
    hipoteca,
    comparacion: c,
    euribor,
}: {
    hipoteca: Hipoteca | null;
    comparacion: Comparacion | null;
    euribor: { mes: string; valor: number }[];
}) {
    const form = useForm({
        capital_pendiente: eurosTexto(
            hipoteca?.capital_pendiente_centimos ?? null,
        ),
        valor_vivienda: eurosTexto(hipoteca?.valor_vivienda_centimos ?? null),
        anos_restantes: hipoteca?.anos_restantes ?? 20,
        diferencial: hipoteca
            ? String(hipoteca.diferencial).replace('.', ',')
            : '',
        mes_revision: hipoteca?.mes_revision ?? 1,
    });
    const guardar = (e: FormEvent) => {
        e.preventDefault();
        form.put('/hipoteca', { preserveScroll: true });
    };
    const ultimos = euribor.slice(-60);

    return (
        <>
            <Head title="Hipoteca" />
            <div className="space-y-6 p-4 md:p-6">
                <h1 className="text-[26px] font-semibold tracking-tight">
                    Hipoteca y Euríbor
                </h1>

                <div className="grid gap-6 xl:grid-cols-[1fr_1fr]">
                    <Tarjeta
                        titulo={
                            c
                                ? `Próxima revisión: ${mes(c.proxima_revision)}`
                                : 'Tu cuota'
                        }
                        nota="estimación"
                    >
                        {c ? (
                            <>
                                <div className="flex flex-wrap items-end gap-10">
                                    <div>
                                        <p className="text-sm text-muted-foreground">
                                            Cuota ahora
                                        </p>
                                        <p className="cifra text-2xl text-muted-foreground">
                                            <Cifra centimos={c.cuota_actual} />
                                        </p>
                                    </div>
                                    <div>
                                        <p className="text-sm text-muted-foreground">
                                            Con el último Euríbor
                                        </p>
                                        <p className="cifra text-4xl font-semibold">
                                            <Cifra centimos={c.cuota_nueva} />
                                        </p>
                                    </div>
                                </div>
                                <p
                                    className={`mt-4 text-[15px] ${c.diferencia_mes > 0 ? 'text-negative' : 'text-positive'}`}
                                >
                                    <Cifra
                                        centimos={Math.abs(c.diferencia_mes)}
                                    />{' '}
                                    {c.diferencia_mes > 0 ? 'más' : 'menos'} al
                                    mes,{' '}
                                    <Cifra
                                        centimos={Math.abs(c.diferencia_ano)}
                                    />{' '}
                                    al año.
                                </p>
                                <p className="mt-4 text-[13px] text-muted-foreground">
                                    Euríbor a 12 meses:{' '}
                                    {pct(c.euribor_anterior)} hace un año y{' '}
                                    {pct(c.euribor_ultimo)} en{' '}
                                    {mes(c.fecha_dato)} (Banco Central Europeo),
                                    más tu diferencial. Sistema francés. Es una
                                    estimación: tu banco usa el Euríbor de un
                                    mes concreto antes de la revisión.
                                </p>
                            </>
                        ) : (
                            <p className="text-sm text-muted-foreground">
                                {hipoteca
                                    ? 'Aún no tenemos el Euríbor del BCE; vuelve en un rato.'
                                    : 'Rellena los datos de tu hipoteca variable y verás cuánto cambia tu cuota.'}
                            </p>
                        )}
                    </Tarjeta>

                    <Tarjeta titulo="Tu hipoteca variable">
                        <form
                            onSubmit={guardar}
                            className="grid gap-4 sm:grid-cols-2"
                        >
                            <div className="grid gap-1.5">
                                <Label htmlFor="capital">
                                    Capital pendiente (€)
                                </Label>
                                <Input
                                    id="capital"
                                    inputMode="decimal"
                                    className="cifra"
                                    value={form.data.capital_pendiente}
                                    onChange={(e) =>
                                        form.setData(
                                            'capital_pendiente',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError
                                    message={form.errors.capital_pendiente}
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="anos">Años que quedan</Label>
                                <Input
                                    id="anos"
                                    type="number"
                                    min={1}
                                    max={40}
                                    className="cifra"
                                    value={form.data.anos_restantes}
                                    onChange={(e) =>
                                        form.setData(
                                            'anos_restantes',
                                            Number(e.target.value),
                                        )
                                    }
                                    required
                                />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="diferencial">
                                    Diferencial (puntos)
                                </Label>
                                <Input
                                    id="diferencial"
                                    inputMode="decimal"
                                    placeholder="0,79"
                                    className="cifra"
                                    value={form.data.diferencial}
                                    onChange={(e) =>
                                        form.setData(
                                            'diferencial',
                                            e.target.value,
                                        )
                                    }
                                    required
                                />
                                <InputError message={form.errors.diferencial} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="revision">
                                    Mes de revisión
                                </Label>
                                <select
                                    id="revision"
                                    value={form.data.mes_revision}
                                    onChange={(e) =>
                                        form.setData(
                                            'mes_revision',
                                            Number(e.target.value),
                                        )
                                    }
                                    className="h-9 rounded-md border bg-transparent px-3 text-sm"
                                >
                                    {MESES.map((m, i) => (
                                        <option key={m} value={i + 1}>
                                            {m}
                                        </option>
                                    ))}
                                </select>
                            </div>
                            <div className="grid gap-1.5 sm:col-span-2">
                                <Label htmlFor="vivienda">
                                    Valor de la vivienda (€, opcional)
                                </Label>
                                <Input
                                    id="vivienda"
                                    inputMode="decimal"
                                    className="cifra"
                                    value={form.data.valor_vivienda}
                                    onChange={(e) =>
                                        form.setData(
                                            'valor_vivienda',
                                            e.target.value,
                                        )
                                    }
                                />
                                <p className="text-[13px] text-muted-foreground">
                                    Si lo indicas, suma a tu patrimonio; lo que
                                    debes de la hipoteca siempre resta.
                                </p>
                            </div>
                            <div className="flex gap-3 sm:col-span-2">
                                <Button
                                    type="submit"
                                    disabled={form.processing}
                                >
                                    Guardar
                                </Button>
                                {hipoteca && (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            router.delete('/hipoteca', {
                                                preserveScroll: true,
                                            })
                                        }
                                    >
                                        Quitar la hipoteca
                                    </Button>
                                )}
                            </div>
                        </form>
                    </Tarjeta>
                </div>

                {ultimos.length > 1 && (
                    <Tarjeta
                        titulo="Euríbor a 12 meses"
                        nota="media mensual, Banco Central Europeo"
                    >
                        <Lineas
                            etiqueta="Euríbor a 12 meses, media mensual"
                            fechas={ultimos.map(
                                (e) =>
                                    `${MESES[Number(e.mes.slice(5)) - 1].slice(0, 3)} ${e.mes.slice(2, 4)}`,
                            )}
                            series={[
                                {
                                    nombre: 'Euríbor 12 meses',
                                    datos: ultimos.map((e) => e.valor),
                                    color: '#f2f2f3',
                                },
                            ]}
                        />
                    </Tarjeta>
                )}
            </div>
        </>
    );
}
