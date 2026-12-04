import { useEffect, useRef, useState } from 'react';
import { euros } from '@/lib/dinero';

const DIAS_SEMANA = ['lun', 'mar', 'mié', 'jue', 'vie', 'sáb', 'dom'];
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

type Dia = { col: number; fila: number; valor: number; fecha: Date };

/** Coloca los 365 días como un calendario: una columna por semana, una fila por día. */
function colocar(ano: number[]): { dias: Dia[]; columnas: number } {
    const hoy = new Date();
    hoy.setHours(12, 0, 0, 0);
    const primero = new Date(hoy);
    primero.setDate(hoy.getDate() - (ano.length - 1));
    const desfase = (primero.getDay() + 6) % 7;
    const dias = ano.map((valor, i) => {
        const fecha = new Date(primero);
        fecha.setDate(primero.getDate() + i);
        const n = i + desfase;

        return { col: Math.floor(n / 7), fila: n % 7, valor, fecha };
    });

    return { dias, columnas: Math.floor((ano.length - 1 + desfase) / 7) + 1 };
}

/**
 * El año de Marta como un campo de líneas: cada raya es un día (columna = semana,
 * fila = día de la semana) y su largo es lo que gastó. Una onda de luz recorre el
 * campo; al pasar el ratón, se lee el día. Sin movimiento, se pinta una vez quieto.
 */
export default function CampoLineas({ ano }: { ano: number[] }) {
    const lienzo = useRef<HTMLCanvasElement>(null);
    const puntero = useRef<{ x: number; y: number } | null>(null);
    const [leido, setLeido] = useState<Dia | null>(null);

    useEffect(() => {
        const c = lienzo.current;
        if (!c) {
            return;
        }
        const ctx = c.getContext('2d');
        if (!ctx) {
            return;
        }
        const { dias, columnas } = colocar(ano);
        const orden = [...ano].sort((a, b) => a - b);
        const tope = orden[Math.floor(orden.length * 0.95)] || 1;
        const quieto = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        let ancho = 0;
        let alto = 0;
        let id = 0;
        let visible = true;
        let ultimo: Dia | null = null;

        const medir = () => {
            const r = c.getBoundingClientRect();
            const ppp = Math.min(window.devicePixelRatio || 1, 2);
            ancho = r.width;
            alto = r.height;
            c.width = ancho * ppp;
            c.height = alto * ppp;
            ctx.setTransform(ppp, 0, 0, ppp, 0, 0);
        };

        const pintar = (t: number) => {
            ctx.clearRect(0, 0, ancho, alto);
            const margen = Math.max(16, ancho * 0.03);
            const paso = (ancho - margen * 2) / columnas;
            const filaAlto = (alto * 0.86) / 7;
            const grueso = Math.max(1.5, Math.min(3, paso * 0.16));
            const centro = { x: ancho * 0.5, y: alto * 1.15 };
            let cerca: Dia | null = null;
            let mejor = Infinity;

            for (const d of dias) {
                const x = margen + paso * (d.col + 0.5);
                const yBase = alto * 0.04 + filaAlto * d.fila;
                const k = Math.min(1, d.valor / tope);
                const largo = d.valor ? filaAlto * (0.18 + 0.68 * k) : 2;
                const y = yBase + (filaAlto - largo) / 2;
                const dist = Math.hypot(x - centro.x, yBase - centro.y);
                const onda = quieto
                    ? 0.7
                    : 0.5 + 0.5 * Math.sin(dist / 46 - t / 900);
                const luz =
                    (d.valor ? 0.22 + 0.55 * k : 0.1) * (0.35 + 0.65 * onda);

                if (puntero.current) {
                    const dd = Math.hypot(
                        puntero.current.x - x,
                        puntero.current.y - (yBase + filaAlto / 2),
                    );
                    if (dd < mejor && dd < paso * 1.2) {
                        mejor = dd;
                        cerca = d;
                    }
                }

                ctx.fillStyle =
                    k > 0.82
                        ? `rgba(47,107,255,${0.45 + 0.55 * onda})`
                        : `rgba(255,255,255,${luz})`;
                ctx.fillRect(x - grueso / 2, y, grueso, largo);
            }

            if (cerca) {
                const x = margen + paso * (cerca.col + 0.5);
                const y = alto * 0.04 + filaAlto * cerca.fila;
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 1;
                ctx.strokeRect(x - paso / 2 + 1, y + 1, paso - 2, filaAlto - 2);
            }
            if (cerca !== ultimo) {
                ultimo = cerca;
                setLeido(cerca);
            }
        };

        const bucle = (t: number) => {
            if (visible) {
                pintar(t);
            }
            id = requestAnimationFrame(bucle);
        };

        medir();
        const obs = new ResizeObserver(() => {
            medir();
            pintar(performance.now());
        });
        obs.observe(c);
        const io = new IntersectionObserver(([e]) => {
            visible = e.isIntersecting;
        });
        io.observe(c);
        const mover = (e: PointerEvent) => {
            const r = c.getBoundingClientRect();
            puntero.current = { x: e.clientX - r.left, y: e.clientY - r.top };
            if (quieto) {
                pintar(0);
            }
        };
        const salir = () => {
            puntero.current = null;
            if (quieto) {
                pintar(0);
            }
        };
        c.addEventListener('pointermove', mover);
        c.addEventListener('pointerleave', salir);

        if (quieto) {
            pintar(0);
        } else {
            id = requestAnimationFrame(bucle);
        }

        return () => {
            cancelAnimationFrame(id);
            obs.disconnect();
            io.disconnect();
            c.removeEventListener('pointermove', mover);
            c.removeEventListener('pointerleave', salir);
        };
    }, [ano]);

    return (
        <div className="absolute inset-0">
            <canvas
                ref={lienzo}
                className="h-full w-full"
                role="img"
                aria-label="El gasto de cada día del último año de la cuenta de ejemplo, como un calendario de rayas"
            />
            <p
                aria-live="polite"
                className="pointer-events-none absolute -top-2 left-1/2 z-10 w-max max-w-[calc(100%-24px)] -translate-x-1/2 rounded-full border border-white/15 bg-black/70 px-3 py-1 text-center font-mono text-[11px] text-white/75 backdrop-blur md:text-[12px]"
            >
                {leido
                    ? `${DIAS_SEMANA[(leido.fecha.getDay() + 6) % 7]} ${leido.fecha.getDate()} ${MESES[leido.fecha.getMonth()]} · ${leido.valor ? euros(leido.valor) : 'sin gastos'}`
                    : 'Cada raya es un día de Marta: cuanto más larga, más gastó'}
            </p>
        </div>
    );
}
