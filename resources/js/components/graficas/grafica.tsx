import {
    BarChart,
    CandlestickChart,
    HeatmapChart,
    LineChart,
    PieChart,
    SankeyChart,
    TreemapChart,
} from 'echarts/charts';
import {
    AriaComponent,
    CalendarComponent,
    DataZoomComponent,
    GridComponent,
    LegendComponent,
    MarkLineComponent,
    TooltipComponent,
    VisualMapComponent,
} from 'echarts/components';
import * as echarts from 'echarts/core';
import type { EChartsCoreOption } from 'echarts/core';
import { SVGRenderer } from 'echarts/renderers';
import { useEffect, useRef } from 'react';
import { temaCountit } from './tema';

// Solo las piezas que usa Countit: el panel no carga ECharts entero.
echarts.use([
    BarChart,
    CandlestickChart,
    HeatmapChart,
    LineChart,
    PieChart,
    SankeyChart,
    TreemapChart,
    AriaComponent,
    CalendarComponent,
    DataZoomComponent,
    GridComponent,
    LegendComponent,
    MarkLineComponent,
    TooltipComponent,
    VisualMapComponent,
    SVGRenderer,
]);
echarts.registerTheme('countit', temaCountit);

const sinMovimiento = () =>
    typeof window !== 'undefined' &&
    window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/** Lienzo de ECharts con el tema de Countit. Recibe la opción ya calculada; no calcula nada financiero. */
export function Grafica({
    opcion,
    alto = 280,
    etiqueta,
    className,
}: {
    opcion: EChartsCoreOption;
    alto?: number;
    etiqueta: string;
    className?: string;
}) {
    const ref = useRef<HTMLDivElement>(null);
    const grafica = useRef<echarts.ECharts | null>(null);

    useEffect(() => {
        if (!ref.current) return;
        const g = echarts.init(ref.current, 'countit', { renderer: 'svg' });
        grafica.current = g;
        const observador = new ResizeObserver(() => g.resize());
        observador.observe(ref.current);

        return () => {
            observador.disconnect();
            g.dispose();
            grafica.current = null;
        };
    }, []);

    useEffect(() => {
        grafica.current?.setOption(
            {
                animation: !sinMovimiento(),
                animationDuration: 700,
                animationEasing: 'cubicOut',
                animationDurationUpdate: 350,
                animationEasingUpdate: 'cubicOut',
                aria: { enabled: true, label: { description: etiqueta } },
                ...opcion,
            },
            { notMerge: true },
        );
    }, [opcion, etiqueta]);

    return (
        <div
            ref={ref}
            role="img"
            aria-label={etiqueta}
            className={className}
            style={{ height: alto, width: '100%' }}
        />
    );
}
