import { Head } from '@inertiajs/react';
import { EstadoVacio, Tarjeta } from '@/components/estado-vacio';
import { Lineas } from '@/components/graficas/piezas';
import { COLOR } from '@/components/graficas/tema';

type Inflacion = {
    mes: string;
    tuya: number;
    oficial: number | null;
    aportes: {
        categoria: string;
        peso: number;
        variacion: number;
        aporte: number;
    }[];
    serie: { mes: string; tuya: number; oficial: number | null }[];
    fuente: string;
};

const MESES = [
    'ene',
    'feb',
    'mar',
    'abr',
    'may',
    'jun',
    'jul',
    'ago',
    'sep',
    'oct',
    'nov',
    'dic',
];
const NOMBRES = [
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
const pct = (v: number, signo = true) =>
    `${signo && v > 0 ? '+' : ''}${v.toLocaleString('es-ES', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} %`;
const mesCorto = (ym: string) =>
    `${MESES[Number(ym.slice(5)) - 1]} ${ym.slice(2, 4)}`;
const mesLargo = (ym: string) =>
    `${NOMBRES[Number(ym.slice(5)) - 1]} de ${ym.slice(0, 4)}`;

/** Tu inflación real: el IPC del INE ponderado por lo que tú gastas, frente al IPC general. */
export default function PaginaInflacion({
    vacio,
    inflacion: r,
    motivo,
    meses,
    actualizado,
}: {
    vacio: boolean;
    inflacion: Inflacion | null;
    motivo: 'pocos_meses' | 'sin_datos_ine' | null;
    meses: number;
    actualizado: string | null;
}) {
    if (vacio || !r) {
        return (
            <>
                <Head title="Tu inflación" />
                <EstadoVacio
                    titulo={
                        motivo === 'sin_datos_ine'
                            ? 'Aún no tenemos los datos del INE'
                            : 'Hace falta más historial'
                    }
                    texto={
                        motivo === 'sin_datos_ine'
                            ? 'Countit descarga el IPC del INE una vez al día. Vuelve en un rato.'
                            : `Para calcular tu inflación necesitamos al menos 3 meses de gastos; ahora hay ${meses}. Importa extractos más largos.`
                    }
                    accion={motivo === 'sin_datos_ine' ? null : undefined}
                />
            </>
        );
    }

    const diferencia =
        r.oficial === null ? null : Math.round((r.tuya - r.oficial) * 10) / 10;
    const maxAporte = Math.max(
        ...r.aportes.map((a) => Math.abs(a.aporte)),
        0.1,
    );

    return (
        <>
            <Head title="Tu inflación" />
            <div className="space-y-6 p-4 md:p-6">
                <h1 className="text-[26px] font-semibold tracking-tight">
                    Tu inflación real
                </h1>

                <div className="grid gap-6 xl:grid-cols-[1fr_1.2fr]">
                    <Tarjeta titulo={`En ${mesLargo(r.mes)}`} nota="estimación">
                        <div className="flex flex-wrap items-end gap-10">
                            <div>
                                <p className="text-sm text-muted-foreground">
                                    La tuya
                                </p>
                                <p className="cifra text-5xl font-semibold">
                                    {pct(r.tuya)}
                                </p>
                            </div>
                            {r.oficial !== null && (
                                <div>
                                    <p className="text-sm text-muted-foreground">
                                        IPC general
                                    </p>
                                    <p className="cifra text-3xl text-muted-foreground">
                                        {pct(r.oficial)}
                                    </p>
                                </div>
                            )}
                        </div>
                        {diferencia !== null && (
                            <p className="mt-5 text-[15px]">
                                {diferencia === 0
                                    ? 'Lo que tú compras ha subido lo mismo que la media.'
                                    : `Lo que tú compras ha subido ${pct(Math.abs(diferencia), false).replace(' %', ' puntos')} ${diferencia > 0 ? 'más' : 'menos'} que la media.`}
                            </p>
                        )}
                        <p className="mt-5 text-[13px] text-muted-foreground">
                            Es una estimación: la variación anual de cada grupo
                            del IPC ponderada por lo que tú gastaste en él en
                            los últimos 12 meses. No son tus precios exactos.
                            Fuente: {r.fuente}
                            {actualizado
                                ? `, datos descargados el ${actualizado.split('-').reverse().join('/')}`
                                : ''}
                            .
                        </p>
                    </Tarjeta>

                    <Tarjeta
                        titulo="Qué la empuja"
                        nota="peso en tu gasto × subida del grupo"
                    >
                        <ul className="space-y-3 text-sm">
                            {r.aportes.map((a) => (
                                <li
                                    key={a.categoria}
                                    className="grid grid-cols-[minmax(0,1fr)_auto] gap-x-4 gap-y-1"
                                >
                                    <span className="truncate">
                                        {a.categoria}
                                    </span>
                                    <span className="cifra text-muted-foreground">
                                        {a.peso.toLocaleString('es-ES')} % ·{' '}
                                        {pct(a.variacion)}
                                    </span>
                                    <span className="relative col-span-2 h-2 bg-muted">
                                        <span
                                            className="absolute inset-y-0 left-1/2"
                                            style={{
                                                width: `${(Math.abs(a.aporte) / maxAporte) * 50}%`,
                                                transform:
                                                    a.aporte < 0
                                                        ? 'translateX(-100%)'
                                                        : undefined,
                                                background:
                                                    a.aporte < 0
                                                        ? COLOR.sube
                                                        : '#3987e5',
                                            }}
                                        />
                                    </span>
                                </li>
                            ))}
                        </ul>
                        <p className="mt-4 text-[13px] text-muted-foreground">
                            A la derecha, lo que sube tu inflación; a la
                            izquierda, lo que la baja.
                        </p>
                    </Tarjeta>
                </div>

                <Tarjeta titulo="Mes a mes" nota="variación anual">
                    <Lineas
                        etiqueta="Tu inflación y el IPC general, mes a mes"
                        fechas={r.serie.map((s) => mesCorto(s.mes))}
                        series={[
                            {
                                nombre: 'La tuya',
                                datos: r.serie.map((s) => s.tuya),
                                color: '#f2f2f3',
                            },
                            {
                                nombre: 'IPC general',
                                datos: r.serie.map((s) => s.oficial),
                                color: '#8a8c92',
                                discontinua: true,
                            },
                        ]}
                    />
                </Tarjeta>
            </div>
        </>
    );
}
