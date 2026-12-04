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
type Punto = { x: number; y: number; largo: number };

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
 * La forma que dibujan las rayas al empezar: la palabra «Countit» o, en pantallas
 * estrechas, las tres barras del logo. Se pinta en un lienzo aparte y se recorre
 * con una rejilla de celdas altas; cada celda con tinta es el sitio de una raya.
 * El tamaño de celda se busca para que salgan unas tantas celdas como días.
 */
function celdasDeLaForma(ancho: number, alto: number, n: number): Punto[] {
    const m = document.createElement('canvas');
    m.width = Math.max(1, Math.round(ancho));
    m.height = Math.max(1, Math.round(alto));
    const g = m.getContext('2d', { willReadFrequently: true });
    if (!g) {
        return [];
    }
    g.fillStyle = '#fff';
    if (ancho < 640) {
        const lado = Math.min(ancho * 0.62, alto * 0.86);
        const x0 = (ancho - lado) / 2;
        const y0 = (alto - lado) / 2;
        const u = lado / 24;
        for (const [x, y, w, h] of [
            [3, 13, 4.5, 8],
            [9.75, 8, 4.5, 13],
            [16.5, 3, 4.5, 18],
        ]) {
            g.fillRect(x0 + x * u, y0 + y * u, w * u, h * u);
        }
    } else {
        const fuente = (t: number) => `600 ${t}px 'Geist Variable', sans-serif`;
        g.font = fuente(100);
        const medida = g.measureText('Countit');
        const tam = Math.min((ancho * 0.86 * 100) / medida.width, alto * 0.9);
        g.font = fuente(tam);
        g.textAlign = 'center';
        g.textBaseline = 'middle';
        g.fillText('Countit', ancho / 2, alto / 2);
    }
    const datos = g.getImageData(0, 0, m.width, m.height).data;
    const tinta = (x: number, y: number) => {
        const px = Math.min(m.width - 1, Math.max(0, Math.round(x)));
        const py = Math.min(m.height - 1, Math.max(0, Math.round(y)));

        return datos[(py * m.width + px) * 4 + 3] > 128 ? 1 : 0;
    };

    const muestrear = (cw: number) => {
        const ch = cw * 2.4;
        const celdas: Punto[] = [];
        for (let x = cw / 2; x < ancho; x += cw) {
            for (let y = ch / 2; y < alto; y += ch) {
                // La celda cuenta si su centro y la mayoría de su altura caen en la letra.
                const dentro =
                    tinta(x, y) +
                    tinta(x, y - ch * 0.3) +
                    tinta(x, y + ch * 0.3);
                if (dentro >= 2) {
                    celdas.push({ x, y: y - ch * 0.42, largo: ch * 0.84 });
                }
            }
        }

        return celdas;
    };

    // Búsqueda binaria del ancho de celda: celdas ≈ días (algo más, mejor que menos).
    const meta = n * 1.05;
    let bajo = 2;
    let altoB = 80;
    let mejor = muestrear(12);
    for (let i = 0; i < 18; i++) {
        const cw = (bajo + altoB) / 2;
        const c = muestrear(cw);
        if (Math.abs(c.length - meta) < Math.abs(mejor.length - meta)) {
            mejor = c;
        }
        if (c.length > meta) {
            bajo = cw;
        } else {
            altoB = cw;
        }
    }

    return mejor.sort((a, b) => a.x - b.x || a.y - b.y);
}

const suave = (k: number) =>
    k < 0.5 ? 4 * k * k * k : 1 - Math.pow(-2 * k + 2, 3) / 2;
const limitar = (k: number) => Math.max(0, Math.min(1, k));
/** Número pseudoaleatorio fijo por raya, para que el desorden inicial no cambie al redimensionar. */
const azar = (i: number) => {
    const s = Math.sin(i * 12.9898) * 43758.5453;

    return s - Math.floor(s);
};

type Fase = 'palabra' | 'cambio' | 'calendario';

/**
 * El año de Marta en 365 rayas. Al cargar llegan desordenadas y forman «Countit»;
 * al bajar, la palabra se deshace y cada raya cae a su sitio en un calendario
 * (columna = semana, fila = día) con el largo de lo que gastó ese día. Ya en el
 * calendario, al pasar el ratón se lee el día. Sin movimiento: calendario quieto.
 */
export default function CampoLineas({ ano }: { ano: number[] }) {
    const lienzo = useRef<HTMLCanvasElement>(null);
    const puntero = useRef<{ x: number; y: number } | null>(null);
    const [leido, setLeido] = useState<Dia | null>(null);
    const [fase, setFase] = useState<Fase>('palabra');

    useEffect(() => {
        const c = lienzo.current;
        const ctx = c?.getContext('2d');
        if (!c || !ctx) {
            return;
        }
        const escena = c.closest<HTMLElement>('[data-escena]');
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
        let palabra: Punto[] = [];
        let calendario: Punto[] = [];
        let paso = 0;
        let filaAlto = 0;
        let ultimo: Dia | null = null;
        let ultimaFase: Fase | null = null;
        const inicio = performance.now();

        const situar = () => {
            const r = c.getBoundingClientRect();
            const ppp = Math.min(window.devicePixelRatio || 1, 2);
            ancho = r.width;
            alto = r.height;
            c.width = ancho * ppp;
            c.height = alto * ppp;
            ctx.setTransform(ppp, 0, 0, ppp, 0, 0);

            const margen = Math.max(16, ancho * 0.03);
            paso = (ancho - margen * 2) / columnas;
            filaAlto = (alto * 0.86) / 7;
            calendario = dias.map((d) => {
                const k = Math.min(1, d.valor / tope);
                const largo = d.valor ? filaAlto * (0.18 + 0.68 * k) : 2;

                return {
                    x: margen + paso * (d.col + 0.5),
                    y: alto * 0.04 + filaAlto * d.fila + (filaAlto - largo) / 2,
                    largo,
                };
            });
            const celdas = celdasDeLaForma(ancho, alto, dias.length);
            // Los días, en orden, ocupan las celdas de izquierda a derecha: el paso
            // de la palabra al calendario se lee como un barrido, no como ruido.
            palabra = dias.map((_, i) =>
                celdas.length
                    ? celdas[Math.floor((i * celdas.length) / dias.length)]
                    : calendario[i],
            );
        };

        const progreso = () => {
            if (quieto || !escena) {
                return 1;
            }
            const r = escena.getBoundingClientRect();
            const recorrido = r.height - window.innerHeight;

            return recorrido > 0 ? limitar(-r.top / (recorrido * 0.8)) : 1;
        };

        const pintar = (t: number) => {
            ctx.clearRect(0, 0, ancho, alto);
            const p = progreso();
            const grueso = Math.max(1.5, Math.min(3, paso * 0.16));
            const centro = { x: ancho * 0.5, y: alto * 1.15 };
            const llegada = quieto ? 1 : (t - inicio) / 1600;
            let cerca: Dia | null = null;
            let mejor = Infinity;

            for (let i = 0; i < dias.length; i++) {
                const d = dias[i];
                const a = palabra[i];
                const b = calendario[i];
                // Cada raya se suelta un poco después que la de su izquierda.
                const k = suave(limitar((p - (a.x / ancho) * 0.35) / 0.65));
                let x = a.x + (b.x - a.x) * k;
                let y = a.y + (b.y - a.y) * k;
                let largo = a.largo + (b.largo - a.largo) * k;

                // Entrada: desde un sitio al azar hasta la palabra, también escalonada.
                const e = suave(limitar(llegada * 1.4 - azar(i) * 0.4));
                if (e < 1) {
                    const ox = azar(i + 7) * ancho;
                    const oy = azar(i + 13) * alto;
                    x = ox + (x - ox) * e;
                    y = oy + (y - oy) * e;
                    largo *= 0.3 + 0.7 * e;
                }

                const v = Math.min(1, d.valor / tope);
                const dist = Math.hypot(x - centro.x, y - centro.y);
                const onda = quieto
                    ? 0.7
                    : 0.5 + 0.5 * Math.sin(dist / 46 - t / 900);
                // En la palabra todas brillan parecido; en el calendario, según el gasto.
                const base =
                    (1 - k) * 0.85 + k * (d.valor ? 0.22 + 0.55 * v : 0.1);
                const luz = base * (0.4 + 0.6 * onda) * e;

                if (puntero.current && p > 0.97) {
                    const dd = Math.hypot(
                        puntero.current.x - b.x,
                        puntero.current.y - (b.y + b.largo / 2),
                    );
                    if (dd < mejor && dd < paso * 1.2) {
                        mejor = dd;
                        cerca = d;
                    }
                }

                ctx.fillStyle =
                    v > 0.82
                        ? `rgba(47,107,255,${(0.45 + 0.55 * onda) * e})`
                        : `rgba(255,255,255,${luz})`;
                ctx.fillRect(x - grueso / 2, y, grueso, largo);
            }

            if (cerca) {
                const x = calendario[dias.indexOf(cerca)].x;
                const y = alto * 0.04 + filaAlto * cerca.fila;
                ctx.strokeStyle = '#ffffff';
                ctx.lineWidth = 1;
                ctx.strokeRect(x - paso / 2 + 1, y + 1, paso - 2, filaAlto - 2);
            }
            if (cerca !== ultimo) {
                ultimo = cerca;
                setLeido(cerca);
            }
            const f: Fase =
                p < 0.04 ? 'palabra' : p > 0.97 ? 'calendario' : 'cambio';
            if (f !== ultimaFase) {
                ultimaFase = f;
                setFase(f);
            }
        };

        const bucle = (t: number) => {
            if (visible) {
                pintar(t);
            }
            id = requestAnimationFrame(bucle);
        };

        situar();
        // La palabra se dibuja con Geist: se rehace la forma cuando la fuente está lista.
        document.fonts
            .load("600 100px 'Geist Variable'")
            .then(() => {
                situar();
                pintar(performance.now());
            })
            .catch(() => null);
        const obs = new ResizeObserver(() => {
            situar();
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

    const texto = leido
        ? `${DIAS_SEMANA[(leido.fecha.getDay() + 6) % 7]} ${leido.fecha.getDate()} ${MESES[leido.fecha.getMonth()]} · ${leido.valor ? euros(leido.valor) : 'sin gastos'}`
        : fase === 'palabra'
          ? '365 rayas, una por cada día de Marta ↓'
          : 'Cada raya es un día de Marta: cuanto más larga, más gastó';

    return (
        <div className="absolute inset-0">
            <canvas
                ref={lienzo}
                className="h-full w-full"
                role="img"
                aria-label="La palabra Countit hecha con 365 rayas, una por cada día del año de la cuenta de ejemplo; al bajar se ordenan en un calendario donde el largo de cada raya es lo que se gastó ese día"
            />
            <p
                aria-live="polite"
                className="pointer-events-none absolute -top-2 left-1/2 z-10 w-max max-w-[calc(100%-24px)] -translate-x-1/2 rounded-full border border-white/15 bg-black/70 px-3 py-1 text-center font-mono text-[11px] text-white/75 backdrop-blur md:text-[12px]"
            >
                {texto}
            </p>
        </div>
    );
}
