/**
 * Tema «countit» para ECharts: terminal de datos oscura.
 * Paleta categórica validada (scripts/validate_palette.js, modo oscuro, superficie #131217):
 * pasa banda de luminosidad, croma, CVD (ΔE 8,4), visión normal (19,3) y contraste 3:1.
 */
export const COLOR = {
    tinta: '#ffffff',
    gris: '#8a8c92',
    regla: '#26252a',
    superficie: '#131217',
    elevado: '#212023',
    acento: '#4a8ad6',
    sube: '#44a282',
    baja: '#e5566f',
    otros: '#6b6b72',
};

/** Orden fijo de colores por entidad; nunca se recicla: lo que pasa de 6 va a «Otros». */
export const CATEGORICA = [
    '#3987e5',
    '#d95926',
    '#199e70',
    '#c98500',
    '#d55181',
    '#9085e9',
];

/** Rampa secuencial de un solo tono (azul), de casi superficie a intenso. */
export const SECUENCIAL = [
    '#1b2433',
    '#1f3a60',
    '#245690',
    '#2f72bd',
    '#3987e5',
];

export const FUENTE = "'Public Sans Variable', system-ui, sans-serif";
export const MONO = "'JetBrains Mono Variable', ui-monospace, monospace";

export const temaCountit = {
    color: CATEGORICA,
    backgroundColor: 'transparent',
    textStyle: { fontFamily: FUENTE, color: COLOR.gris, fontSize: 12 },
    title: { textStyle: { color: COLOR.tinta } },
    legend: {
        textStyle: { color: COLOR.gris, fontSize: 12 },
        icon: 'roundRect',
        itemWidth: 10,
        itemHeight: 10,
    },
    tooltip: {
        backgroundColor: '#1c1b1f',
        borderColor: '#2f2e33',
        borderWidth: 1,
        padding: [8, 10],
        textStyle: { color: COLOR.tinta, fontSize: 12, fontFamily: FUENTE },
        extraCssText:
            'box-shadow:0 12px 28px rgba(0,0,0,.35);border-radius:6px;',
    },
    categoryAxis: {
        axisLine: { lineStyle: { color: COLOR.regla } },
        axisTick: { show: false },
        axisLabel: { color: COLOR.gris, fontFamily: FUENTE },
        splitLine: { show: false },
    },
    valueAxis: {
        axisLine: { show: false },
        axisTick: { show: false },
        axisLabel: { color: COLOR.gris, fontFamily: MONO, fontSize: 11 },
        splitLine: { lineStyle: { color: COLOR.regla } },
    },
    timeAxis: {
        axisLine: { lineStyle: { color: COLOR.regla } },
        axisTick: { show: false },
        axisLabel: { color: COLOR.gris, fontFamily: FUENTE },
        splitLine: { show: false },
    },
    dataZoom: {
        borderColor: COLOR.regla,
        fillerColor: 'rgba(74,138,214,0.12)',
        handleStyle: { color: COLOR.elevado, borderColor: COLOR.acento },
        moveHandleStyle: { color: COLOR.elevado },
        textStyle: { color: COLOR.gris },
        dataBackground: {
            lineStyle: { color: COLOR.gris, width: 1 },
            areaStyle: { color: 'rgba(138,140,146,0.12)' },
        },
        selectedDataBackground: {
            lineStyle: { color: COLOR.acento },
            areaStyle: { color: 'rgba(74,138,214,0.18)' },
        },
    },
};

const eurosCompactos = new Intl.NumberFormat('es-ES', {
    style: 'currency',
    currency: 'EUR',
    notation: 'compact',
    maximumFractionDigits: 1,
});
const eurosExactos = new Intl.NumberFormat('es-ES', {
    style: 'currency',
    currency: 'EUR',
    useGrouping: 'always',
});

/** Céntimos → «1,2 mil €» para ejes. */
export const ejeEuros = (centimos: number) =>
    eurosCompactos.format(centimos / 100);
/** Céntimos → «1.234,56 €» para tooltips. */
export const textoEuros = (centimos: number) =>
    eurosExactos.format(centimos / 100);
