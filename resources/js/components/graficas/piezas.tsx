import { useEffect, useMemo, useState } from 'react';
import { Grafica } from './grafica';
import {
    CATEGORICA,
    COLOR,
    MONO,
    SECUENCIAL,
    ejeEuros,
    textoEuros,
} from './tema';

/** Pantalla estrecha: las gráficas quitan texto para que no se encime. */
function useEstrecho() {
    const consulta = '(max-width: 640px)';
    const [estrecho, setEstrecho] = useState(
        () =>
            typeof window !== 'undefined' &&
            window.matchMedia(consulta).matches,
    );
    useEffect(() => {
        const m = window.matchMedia(consulta);
        const cambiar = () => setEstrecho(m.matches);
        m.addEventListener('change', cambiar);

        return () => m.removeEventListener('change', cambiar);
    }, []);

    return estrecho;
}

type Tip = { name?: string; value?: unknown; data?: unknown; marker?: string };

const fechaLarga = new Intl.DateTimeFormat('es-ES', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});
const fechaTexto = (iso: string) =>
    fechaLarga.format(new Date(`${iso.slice(0, 10)}T12:00:00`));
const porcentaje = (v: number) =>
    `${v > 0 ? '+' : ''}${v.toLocaleString('es-ES', { minimumFractionDigits: 1, maximumFractionDigits: 1 })} %`;

/** Color fijo por posición en la lista (que el servidor ya da ordenada); lo que pasa de 6 es «Otros». */
export const colorDe = (i: number, nombre?: string) =>
    nombre === 'Otros' ? COLOR.otros : (CATEGORICA[i] ?? COLOR.otros);

/** A dónde va el dinero: ingresos → categorías y ahorro. */
export function Sankey({
    nodos,
    enlaces,
    alto = 360,
}: {
    nodos: { nombre: string }[];
    enlaces: { origen: string; destino: string; valor: number }[];
    alto?: number;
}) {
    const estrecho = useEstrecho();
    const opcion = useMemo(
        () => ({
            tooltip: {
                trigger: 'item',
                formatter: (p: Tip & { dataType?: string }) => {
                    const d = p.data as {
                        source?: string;
                        target?: string;
                        value: number;
                    };
                    return p.dataType === 'edge'
                        ? `${d.source} → ${d.target}<br/><b style="font-family:${MONO}">${textoEuros(d.value)}</b>`
                        : `${p.name}<br/><b style="font-family:${MONO}">${textoEuros(Number(p.value))}</b>`;
                },
            },
            series: [
                {
                    type: 'sankey',
                    left: 2,
                    right: estrecho ? 118 : 200,
                    top: 8,
                    bottom: 8,
                    nodeWidth: 10,
                    nodeGap: 10,
                    nodeAlign: 'left',
                    draggable: false,
                    emphasis: { focus: 'adjacency' },
                    data: nodos.map((n) => ({
                        name: n.nombre,
                        label: {
                            show: !(estrecho && n.nombre === 'Ingresos'),
                        },
                        itemStyle: {
                            color:
                                n.nombre === 'Ahorro'
                                    ? COLOR.sube
                                    : n.nombre === 'Déficit'
                                      ? COLOR.baja
                                      : n.nombre === 'Ingresos'
                                        ? COLOR.acento
                                        : '#8a8c92',
                            borderWidth: 0,
                        },
                    })),
                    links: enlaces.map((e) => ({
                        source: e.origen,
                        target: e.destino,
                        value: e.valor,
                    })),
                    lineStyle: {
                        color: '#8a8c92',
                        opacity: 0.18,
                        curveness: 0.5,
                    },
                    label: {
                        color: COLOR.tinta,
                        fontSize: estrecho ? 10 : 12,
                        formatter: (p: Tip) =>
                            estrecho
                                ? `${p.name}`
                                : `${p.name}  {v|${ejeEuros(Number(p.value))}}`,
                        width: estrecho ? 108 : undefined,
                        overflow: 'truncate',
                        rich: {
                            v: {
                                padding: [0, 0, 0, 6],
                                color: COLOR.gris,
                                fontFamily: MONO,
                                fontSize: 11,
                            },
                        },
                    },
                },
            ],
        }),
        [nodos, enlaces, estrecho],
    );

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta="Flujo del dinero del periodo: de los ingresos a cada categoría de gasto y al ahorro"
        />
    );
}

/** Patrimonio neto día a día, con zoom por fechas. */
export function AreaPatrimonio({
    serie,
    alto = 300,
}: {
    serie: { fecha: string; neto: number }[];
    alto?: number;
}) {
    const opcion = useMemo(
        () => ({
            grid: { left: 64, right: 16, top: 16, bottom: 64 },
            tooltip: {
                trigger: 'axis',
                axisPointer: { type: 'line', lineStyle: { color: COLOR.gris } },
                formatter: (ps: Tip[]) => {
                    const [f, v] = ps[0].value as [string, number];
                    return `${fechaTexto(f)}<br/><b style="font-family:${MONO}">${textoEuros(v)}</b>`;
                },
            },
            xAxis: { type: 'time' },
            yAxis: {
                type: 'value',
                scale: true,
                axisLabel: { formatter: ejeEuros },
            },
            dataZoom: [
                { type: 'inside' },
                { type: 'slider', height: 24, bottom: 12 },
            ],
            series: [
                {
                    type: 'line',
                    name: 'Patrimonio neto',
                    showSymbol: false,
                    lineStyle: { width: 2, color: COLOR.acento },
                    itemStyle: { color: COLOR.acento },
                    areaStyle: {
                        color: {
                            type: 'linear',
                            x: 0,
                            y: 0,
                            x2: 0,
                            y2: 1,
                            colorStops: [
                                { offset: 0, color: 'rgba(47,107,255,0.28)' },
                                { offset: 1, color: 'rgba(47,107,255,0)' },
                            ],
                        },
                    },
                    data: serie.map((p) => [p.fecha, p.neto]),
                },
            ],
        }),
        [serie],
    );

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta="Evolución diaria del patrimonio neto"
        />
    );
}

/** Peso de cada categoría en el gasto del periodo. */
export function Treemap({
    items,
    alto = 320,
}: {
    items: { etiqueta: string; total: number }[];
    alto?: number;
}) {
    const opcion = useMemo(
        () => ({
            tooltip: {
                formatter: (p: Tip) =>
                    `${p.name}<br/><b style="font-family:${MONO}">${textoEuros(Number(p.value))}</b>`,
            },
            series: [
                {
                    type: 'treemap',
                    roam: false,
                    nodeClick: false,
                    breadcrumb: { show: false },
                    left: 0,
                    top: 0,
                    right: 0,
                    bottom: 0,
                    itemStyle: {
                        borderColor: COLOR.superficie,
                        borderWidth: 2,
                        gapWidth: 2,
                    },
                    label: {
                        color: '#ffffff',
                        fontSize: 12,
                        formatter: (p: Tip) =>
                            `${p.name}\n{v|${textoEuros(Number(p.value))}}`,
                        rich: {
                            v: {
                                fontFamily: MONO,
                                fontSize: 11,
                                color: 'rgba(255,255,255,.8)',
                                padding: [4, 0, 0, 0],
                            },
                        },
                    },
                    data: items.map((it, i) => ({
                        name: it.etiqueta,
                        value: it.total,
                        itemStyle: { color: colorDe(i, it.etiqueta) },
                    })),
                },
            ],
        }),
        [items],
    );

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta="Gasto por categoría en el periodo"
        />
    );
}

/** Mapa de calor del gasto de cada día del año, como un calendario. */
export function Calendario({
    ano,
    datos,
    alto = 190,
}: {
    ano: number;
    datos: [string, number][];
    alto?: number;
}) {
    const opcion = useMemo(() => {
        const valores = datos.map((d) => d[1]).sort((a, b) => a - b);
        const tope = valores[Math.floor(valores.length * 0.95)] ?? 1;
        return {
            tooltip: {
                formatter: (p: Tip) => {
                    const [f, v] = p.value as [string, number];
                    return `${fechaTexto(f)}<br/><b style="font-family:${MONO}">${textoEuros(v)}</b> de gasto`;
                },
            },
            visualMap: {
                type: 'piecewise',
                orient: 'horizontal',
                right: 0,
                bottom: 0,
                itemWidth: 12,
                itemHeight: 12,
                textStyle: { color: COLOR.gris, fontSize: 11 },
                pieces: [
                    {
                        min: 0,
                        max: tope * 0.25,
                        label: `< ${ejeEuros(tope * 0.25)}`,
                        color: SECUENCIAL[1],
                    },
                    {
                        min: tope * 0.25,
                        max: tope * 0.5,
                        label: `${ejeEuros(tope * 0.25)} – ${ejeEuros(tope * 0.5)}`,
                        color: SECUENCIAL[2],
                    },
                    {
                        min: tope * 0.5,
                        max: tope,
                        label: `${ejeEuros(tope * 0.5)} – ${ejeEuros(tope)}`,
                        color: SECUENCIAL[3],
                    },
                    {
                        min: tope,
                        label: `> ${ejeEuros(tope)}`,
                        color: SECUENCIAL[4],
                    },
                ],
            },
            calendar: {
                range: String(ano),
                top: 24,
                left: 40,
                right: 8,
                bottom: 36,
                cellSize: ['auto', 14],
                splitLine: { show: false },
                itemStyle: {
                    color: COLOR.superficie,
                    borderColor: '#1b1a1f',
                    borderWidth: 2,
                },
                yearLabel: { show: false },
                dayLabel: {
                    firstDay: 1,
                    nameMap: ['D', 'L', 'M', 'X', 'J', 'V', 'S'],
                    color: COLOR.gris,
                    fontSize: 10,
                },
                monthLabel: {
                    nameMap: [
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
                    ],
                    color: COLOR.gris,
                    fontSize: 11,
                },
            },
            series: [
                { type: 'heatmap', coordinateSystem: 'calendar', data: datos },
            ],
        };
    }, [ano, datos]);

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta={`Gasto de cada día de ${ano}`}
        />
    );
}

/** Gasto de cada mes, apilado por categoría. */
export function BarrasMes({
    meses,
    series,
    alto = 300,
}: {
    meses: string[];
    series: { etiqueta: string; datos: number[] }[];
    alto?: number;
}) {
    const opcion = useMemo(
        () => ({
            grid: { left: 72, right: 8, top: 40, bottom: 28 },
            legend: { type: 'scroll', top: 0, left: 0, right: 0 },
            tooltip: {
                trigger: 'axis',
                axisPointer: {
                    type: 'shadow',
                    shadowStyle: { color: 'rgba(255,255,255,0.04)' },
                },
                valueFormatter: (v: number) => textoEuros(v),
            },
            xAxis: { type: 'category', data: meses },
            yAxis: { type: 'value', axisLabel: { formatter: ejeEuros } },
            series: series.map((s, i) => ({
                type: 'bar',
                name: s.etiqueta,
                stack: 'gasto',
                barMaxWidth: 28,
                itemStyle: {
                    color: colorDe(i, s.etiqueta),
                    borderColor: COLOR.superficie,
                    borderWidth: 1,
                },
                data: s.datos,
            })),
        }),
        [meses, series],
    );

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta="Gasto de cada mes por categoría"
        />
    );
}

/** Velas japonesas de un instrumento, con zoom. */
export function Velas({
    velas,
    divisa,
    alto = 340,
}: {
    velas: {
        fecha: string;
        apertura: number;
        maximo: number;
        minimo: number;
        cierre: number;
    }[];
    divisa: string;
    alto?: number;
}) {
    const opcion = useMemo(() => {
        const precio = new Intl.NumberFormat('es-ES', {
            style: 'currency',
            currency: divisa,
        });
        return {
            grid: { left: 64, right: 16, top: 16, bottom: 64 },
            tooltip: {
                trigger: 'axis',
                axisPointer: {
                    type: 'cross',
                    lineStyle: { color: COLOR.gris },
                },
                formatter: (ps: Tip[]) => {
                    const i = (ps[0] as { dataIndex: number }).dataIndex;
                    const v = velas[i];
                    return `${fechaTexto(v.fecha)}<br/><span style="font-family:${MONO}">A ${precio.format(v.apertura)} · C ${precio.format(v.cierre)}<br/>Máx ${precio.format(v.maximo)} · Mín ${precio.format(v.minimo)}</span>`;
                },
            },
            xAxis: {
                type: 'category',
                data: velas.map((v) => v.fecha),
                axisLabel: {
                    formatter: (f: string) =>
                        f.slice(5).split('-').reverse().join('/'),
                },
            },
            yAxis: {
                type: 'value',
                scale: true,
                axisLabel: { formatter: (v: number) => precio.format(v) },
            },
            dataZoom: [
                { type: 'inside', start: 60, end: 100 },
                { type: 'slider', height: 24, bottom: 12, start: 60, end: 100 },
            ],
            series: [
                {
                    type: 'candlestick',
                    data: velas.map((v) => [
                        v.apertura,
                        v.cierre,
                        v.minimo,
                        v.maximo,
                    ]),
                    itemStyle: {
                        color: COLOR.sube,
                        color0: COLOR.baja,
                        borderColor: COLOR.sube,
                        borderColor0: COLOR.baja,
                    },
                },
            ],
        };
    }, [velas, divisa]);

    return (
        <Grafica
            opcion={opcion}
            alto={alto}
            etiqueta="Velas diarias del precio: apertura, cierre, máximo y mínimo"
        />
    );
}

/** Varias líneas sobre el mismo eje (p. ej. tu inflación frente a la oficial), en %. */
export function Lineas({
    fechas,
    series,
    alto = 260,
    etiqueta,
    unidad = 'pct',
}: {
    fechas: string[];
    series: {
        nombre: string;
        datos: (number | null)[];
        color?: string;
        discontinua?: boolean;
    }[];
    alto?: number;
    etiqueta: string;
    unidad?: 'pct' | 'euros';
}) {
    const opcion = useMemo(() => {
        const fmt = unidad === 'pct' ? porcentaje : textoEuros;
        return {
            grid: { left: 64, right: 16, top: 40, bottom: 28 },
            legend: { type: 'scroll', top: 0, left: 0, right: 0 },
            tooltip: {
                trigger: 'axis',
                valueFormatter: (v: number) => fmt(v),
            },
            xAxis: { type: 'category', data: fechas, boundaryGap: false },
            yAxis: {
                type: 'value',
                scale: true,
                axisLabel: {
                    formatter:
                        unidad === 'pct' ? (v: number) => `${v} %` : ejeEuros,
                },
            },
            series: series.map((s, i) => ({
                type: 'line',
                name: s.nombre,
                symbol: 'circle',
                symbolSize: 8,
                showSymbol: false,
                lineStyle: {
                    width: 2,
                    type: s.discontinua ? 'dashed' : 'solid',
                    color: s.color ?? colorDe(i),
                },
                itemStyle: { color: s.color ?? colorDe(i) },
                data: s.datos,
            })),
        };
    }, [fechas, series, unidad]);

    return <Grafica opcion={opcion} alto={alto} etiqueta={etiqueta} />;
}
