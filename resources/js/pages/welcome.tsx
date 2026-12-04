import { Head, Link, router } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import CampoLineas from '@/components/landing/campo-lineas';
import type { Mes } from '@/components/landing/ciudad-3d';
import HistoriaFija, { Cruces } from '@/components/landing/historia-fija';
import { euros } from '@/lib/dinero';
import fotoBce from '../../images/fotos/bce.webp';
import fotoBilletes from '../../images/fotos/billetes.webp';
import fotoIne from '../../images/fotos/ine.webp';
import fotoMercado from '../../images/fotos/mercado.webp';
import fotoMonedas from '../../images/fotos/monedas.webp';

const Ciudad3D = lazy(() => import('@/components/landing/ciudad-3d'));

type Props = {
    demo: boolean;
    dentro: boolean;
    resumenMensual: Mes[];
    mes: {
        etiqueta: string;
        ingresos: number;
        gastos: number;
        ahorro: number;
        categorias: { etiqueta: string; total: number }[];
    };
    dias: [string, number][];
    ano: number[];
    ejemplos: {
        fecha: string;
        concepto: string;
        importe: number;
        categoria: string | null;
    }[];
};

const NOMBRES_MES = [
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
const nombreMes = (ym: string) =>
    `${NOMBRES_MES[Number(ym.slice(5, 7)) - 1]} ${ym.slice(0, 4)}`;
const conSigno = (c: number) => (c > 0 ? `+${euros(c)}` : euros(c));
const MARGEN = 'mx-auto w-full max-w-[1320px] px-5 md:px-10';
const TITULO = 'font-medium tracking-[-0.035em]';
const BOTON_AZUL =
    'inline-flex h-11 items-center rounded-md bg-[#2f6bff] px-5 text-[15px] font-medium text-white transition hover:bg-[#4b80ff] active:translate-y-px';
const BOTON_BLANCO =
    'inline-flex h-11 items-center rounded-md bg-white px-5 text-[15px] font-medium text-black transition hover:bg-white/85 active:translate-y-px';

const CREDITOS = [
    ['Puesto del Mercado Central de Valencia', 'Nicolas Vollmer', 'CC BY 2.0'],
    ['Monedas de euro', 'Mario Antonio Pena Zapatería', 'CC BY-SA 2.0'],
    ['Billetes de euro', 'Lionel Allorge', 'CC BY-SA 3.0'],
    ['Sede del INE, Madrid', 'Rick Ligthelm', 'CC BY 2.0'],
    ['Sede del BCE, Fráncfort', 'DXR', 'CC BY-SA 4.0'],
] as const;

/** ¿Se puede pintar la ciudad 3D? Pantalla ancha, WebGL y sin «reducir movimiento». */
function useTresD() {
    const [si, setSi] = useState(false);
    useEffect(() => {
        const ancho = window.matchMedia('(min-width: 768px)').matches;
        const quieto = window.matchMedia(
            '(prefers-reduced-motion: reduce)',
        ).matches;
        let webgl = false;
        try {
            webgl = !!document.createElement('canvas').getContext('webgl2');
        } catch {
            webgl = false;
        }
        setSi(ancho && !quieto && webgl);
    }, []);

    return si;
}

function entrarDemo() {
    router.post(
        '/demo/entrar',
        {},
        {
            onError: (e) => e.demo && alert(e.demo),
        },
    );
}

export default function Welcome(p: Props) {
    return (
        <>
            <Head title="Tus finanzas, por fin legibles">
                <meta
                    name="description"
                    content="Sube el extracto de tu banco en CSV o Excel y mira a dónde va cada euro, sin dar acceso a tu banco."
                />
            </Head>
            <div className="min-h-screen overflow-x-clip bg-black text-white">
                {p.demo && (
                    <button
                        type="button"
                        onClick={entrarDemo}
                        className="relative z-30 block h-9 w-full bg-[#2f6bff] text-[13px] font-medium text-white hover:bg-[#4b80ff]"
                    >
                        Prueba el año de Marta
                        <span className="hidden sm:inline">
                            : una cuenta de ejemplo que se borra sola en 24
                            horas
                        </span>{' '}
                        →
                    </button>
                )}
                <Cabecera dentro={p.dentro} />
                <Portada {...p} />
                <HistoriaFija ejemplos={p.ejemplos} mes={p.mes} />
                <AnoDeMarta resumenMensual={p.resumenMensual} />
                <DondeVa {...p} />
                <DosCaminos {...p} />
                <Fuentes />
                <Privacidad />
                <Preguntas />
                <Final {...p} />
                <Pie />
            </div>
        </>
    );
}

function Cabecera({ dentro }: { dentro: boolean }) {
    return (
        <header className="sticky top-3 z-20 mx-auto mt-3 flex w-[min(640px,calc(100%-24px))] items-center justify-between rounded-lg border border-white/10 bg-[#111113]/85 py-1.5 pr-1.5 pl-4 backdrop-blur-md">
            <Link
                href="/"
                className="flex items-center gap-2 text-[17px] font-medium tracking-tight"
            >
                <AppLogoIcon className="size-5 fill-[#2f6bff]" />
                Countit
            </Link>
            <nav className="flex items-center gap-5 text-[14px]">
                <a
                    href="#que"
                    className="hidden text-white/75 transition hover:text-white sm:inline"
                >
                    Qué hace
                </a>
                <a
                    href="#fuentes"
                    className="hidden text-white/75 transition hover:text-white sm:inline"
                >
                    Datos
                </a>
                <a
                    href="#preguntas"
                    className="hidden text-white/75 transition hover:text-white sm:inline"
                >
                    Preguntas
                </a>
                <Link
                    href={dentro ? '/resumen' : '/login'}
                    className="inline-flex h-9 items-center rounded-md bg-[#2f6bff] px-4 font-medium transition hover:bg-[#4b80ff]"
                >
                    {dentro ? 'Ir a tu panel' : 'Entrar'}
                </Link>
            </nav>
        </header>
    );
}

/** Portada: el campo de líneas del año de Marta a toda pantalla y el titular abajo. */
function Portada(p: Props) {
    // Con movimiento, la portada mide dos pantallas y su contenido se queda fijo:
    // ese recorrido es el que convierte la palabra en el calendario.
    const [quieto, setQuieto] = useState(false);
    useEffect(() => {
        setQuieto(
            window.matchMedia('(prefers-reduced-motion: reduce)').matches,
        );
    }, []);

    return (
        <section
            data-escena
            className={`relative -mt-[60px] ${quieto ? '' : 'h-[max(1280px,200svh)]'}`}
        >
            <div className="sticky top-0 flex h-[max(640px,100svh)] flex-col justify-end overflow-hidden">
                <div className="absolute inset-x-0 top-[72px] bottom-[34%]">
                    <CampoLineas ano={p.ano} />
                </div>
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-[40%] bg-gradient-to-t from-black via-black/90 to-transparent" />
                <div className={`${MARGEN} relative pb-[9vh] text-center`}>
                    <h1
                        className={`${TITULO} mx-auto max-w-[16ch] text-[clamp(46px,7vw,104px)] leading-[0.98]`}
                    >
                        Tu dinero, por fin legible.
                    </h1>
                    <p className="mx-auto mt-6 max-w-[44ch] text-[18px] text-white/75">
                        Sube el extracto de tu banco en CSV o Excel y mira a
                        dónde va cada euro. Sin dar acceso a tu banco.
                    </p>
                    <div className="mt-8 flex flex-wrap justify-center gap-3">
                        {p.demo && (
                            <button
                                type="button"
                                onClick={entrarDemo}
                                className={BOTON_AZUL}
                            >
                                Probar la cuenta de ejemplo
                            </button>
                        )}
                        <Link href="/register" className={BOTON_BLANCO}>
                            Crear tu cuenta
                        </Link>
                    </div>
                </div>
            </div>
        </section>
    );
}

/** El año de Marta mes a mes: la ciudad 3D (o las barras planas) y la lectura del mes elegido. */
function AnoDeMarta({ resumenMensual }: { resumenMensual: Mes[] }) {
    const [elegido, setElegido] = useState(
        Math.max(0, resumenMensual.length - 1),
    );
    const tresD = useTresD();
    const m = resumenMensual[elegido];
    const media =
        resumenMensual.reduce((s, x) => s + x.gasto, 0) / resumenMensual.length;

    return (
        <section className={`${MARGEN} pt-36`}>
            <div className="grid gap-6 md:grid-cols-12 md:items-end">
                <h2
                    className={`${TITULO} text-[clamp(36px,4.6vw,68px)] leading-[1] md:col-span-7`}
                >
                    Un año entero, mes a mes.
                </h2>
                <p className="text-[17px] text-white/70 md:col-span-5">
                    Pasa por cada mes del año de Marta: lo que gastó, lo que
                    ahorró y cómo va frente a su media. Así se ve tu panel.
                </p>
            </div>
            <div className="relative mt-12 flex h-[620px] flex-col border border-white/12 bg-[#0b0b0d] lg:h-[clamp(560px,calc(100svh-140px),720px)]">
                <Cruces />
                <div className="px-5 pt-8 text-[13px] sm:px-10">
                    <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                        <div>
                            <p className="text-white/55">
                                El año de Marta · cuenta de ejemplo
                            </p>
                            <p className="mt-1 text-2xl font-medium tracking-tight first-letter:uppercase">
                                {nombreMes(m.mes)}
                            </p>
                        </div>
                        <dl className="flex gap-8">
                            <div>
                                <dt className="text-white/55">Gastado</dt>
                                <dd className="cifra text-2xl">
                                    {euros(m.gasto)}
                                </dd>
                            </div>
                            <div>
                                <dt className="text-white/55">
                                    {m.ahorro >= 0 ? 'Ahorrado' : 'Faltó'}
                                </dt>
                                <dd
                                    className={`cifra text-2xl ${m.ahorro >= 0 ? 'text-positive' : 'text-negative'}`}
                                >
                                    {conSigno(m.ahorro)}
                                </dd>
                            </div>
                        </dl>
                    </div>
                    <p className="mt-2 text-white/55">
                        {m.gasto > media ? 'Por encima' : 'Por debajo'} de su
                        media mensual ({euros(Math.round(media))}).
                    </p>
                    <div
                        className="mt-4 grid grid-cols-12 gap-0.5"
                        role="group"
                        aria-label="Elegir mes"
                    >
                        {resumenMensual.map((x, i) => (
                            <button
                                key={x.mes}
                                type="button"
                                onClick={() => setElegido(i)}
                                onMouseEnter={() => setElegido(i)}
                                aria-pressed={i === elegido}
                                aria-label={nombreMes(x.mes)}
                                className={`cifra h-8 border-b-2 text-[11px] uppercase transition-colors ${i === elegido ? 'border-[#2f6bff] text-white' : 'border-white/10 text-white/45 hover:text-white'}`}
                            >
                                {NOMBRES_MES[Number(x.mes.slice(5, 7)) - 1][0]}
                            </button>
                        ))}
                    </div>
                </div>
                <div className="relative min-h-0 flex-1">
                    {tresD ? (
                        <Suspense fallback={null}>
                            <Ciudad3D
                                meses={resumenMensual}
                                elegido={elegido}
                                alElegir={setElegido}
                            />
                        </Suspense>
                    ) : (
                        <BarrasFijas meses={resumenMensual} elegido={elegido} />
                    )}
                </div>
                <p className="px-5 pb-5 text-right text-[13px] text-white/55 sm:px-10">
                    Altura: lo gastado cada mes · franja verde: lo ahorrado
                </p>
            </div>
        </section>
    );
}

/** Sin 3D (móvil, sin WebGL o con «reducir movimiento»): las mismas 12 columnas, planas. */
function BarrasFijas({ meses, elegido }: { meses: Mes[]; elegido: number }) {
    const maximo = Math.max(
        ...meses.map((m) => m.gasto + Math.max(0, m.ahorro)),
        1,
    );

    return (
        <div className="absolute inset-x-5 top-6 bottom-3 flex items-end gap-1.5 sm:inset-x-10">
            {meses.map((m, i) => (
                <div
                    key={m.mes}
                    className="crece flex h-full flex-1 flex-col justify-end"
                >
                    {m.ahorro > 0 && (
                        <div
                            className="bg-positive"
                            style={{ height: `${(m.ahorro / maximo) * 100}%` }}
                        />
                    )}
                    <div
                        className={`border border-[#2f6bff]/60 transition-colors ${i === elegido ? 'bg-[#2f6bff]' : 'bg-[#111a33]'}`}
                        style={{ height: `${(m.gasto / maximo) * 100}%` }}
                    />
                </div>
            ))}
        </div>
    );
}

/** Foto con revelado al entrar en pantalla y su pie. */
function Foto({
    src,
    alt,
    className = '',
    children,
}: {
    src: string;
    alt: string;
    className?: string;
    children?: React.ReactNode;
}) {
    return (
        <figure className={`revela relative overflow-hidden ${className}`}>
            <img
                src={src}
                alt={alt}
                loading="lazy"
                decoding="async"
                className="absolute inset-0 h-full w-full object-cover"
            />
            {children}
        </figure>
    );
}

/** A dónde fue el dinero: fotos del mundo del gasto con las cifras reales de Marta encima. */
function DondeVa(p: Props) {
    const comida =
        p.mes.categorias.find((c) => /aliment/i.test(c.etiqueta)) ??
        p.mes.categorias[0];
    const conGasto = p.ano.filter((v) => v > 0);
    const mediaDia = conGasto.length
        ? Math.round(conGasto.reduce((s, v) => s + v, 0) / p.ano.length)
        : 0;
    const totalAno = p.resumenMensual.reduce((s, m) => s + m.gasto, 0);

    return (
        <section className={`${MARGEN} pt-40`}>
            <h2
                className={`${TITULO} max-w-[18ch] text-[clamp(36px,4.6vw,68px)] leading-[1]`}
            >
                Lo pequeño, sumado, se ve.
            </h2>
            <div className="mt-12 grid gap-3 md:grid-cols-12">
                <Foto
                    src={fotoMercado}
                    alt="Fruta en un puesto del Mercado Central de Valencia"
                    className="h-[440px] md:col-span-7 md:h-[600px]"
                >
                    <figcaption className="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/85 to-transparent p-6 pt-24 md:p-8 md:pt-32">
                        {comida && (
                            <>
                                <p className="text-[14px] text-white/75">
                                    {comida.etiqueta}, en {p.mes.etiqueta}
                                </p>
                                <p className="mt-1 text-[clamp(32px,3.4vw,52px)] font-medium tracking-tight tabular-nums">
                                    {euros(comida.total)}
                                </p>
                            </>
                        )}
                    </figcaption>
                </Foto>
                <div className="grid gap-3 md:col-span-5">
                    <Foto
                        src={fotoMonedas}
                        alt="Monedas de uno y dos euros sobre una tela"
                        className="h-[290px]"
                    >
                        <figcaption className="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-black/80 to-transparent p-6">
                            <p className="text-[14px] text-white/75">
                                Gasto medio de cada día del último año
                            </p>
                            <p className="mt-1 text-[36px] font-medium tracking-tight tabular-nums">
                                {euros(mediaDia)} al día
                            </p>
                        </figcaption>
                    </Foto>
                    <Foto
                        src={fotoBilletes}
                        alt="Billetes de diez y veinte euros"
                        className="h-[290px]"
                    >
                        <figcaption className="absolute inset-0 flex flex-col justify-end bg-gradient-to-t from-black/80 to-transparent p-6">
                            <p className="text-[14px] text-white/75">
                                Gastado en los últimos 12 meses
                            </p>
                            <p className="mt-1 text-[36px] font-medium tracking-tight tabular-nums">
                                {euros(totalAno)}
                            </p>
                        </figcaption>
                    </Foto>
                </div>
            </div>
        </section>
    );
}

/** Dos maneras de empezar, en dos tarjetas con su botón a lo ancho. */
function DosCaminos(p: Props) {
    const max = Math.max(...p.resumenMensual.map((m) => m.gasto), 1);

    return (
        <section className={`${MARGEN} grid gap-3 pt-40 md:grid-cols-2`}>
            <article className="group relative flex min-h-[380px] flex-col overflow-hidden rounded-lg bg-[#161618] p-3 md:min-h-[460px]">
                <div className="flex flex-1 flex-col items-start justify-between gap-6 p-5 sm:flex-row">
                    <h3
                        className={`${TITULO} text-[clamp(32px,3vw,44px)] leading-none text-white/35 transition-colors group-hover:text-white`}
                    >
                        Con el año
                        <br />
                        de Marta
                    </h3>
                    <div
                        className="flex h-28 items-end gap-1"
                        aria-hidden="true"
                    >
                        {p.resumenMensual.map((m) => (
                            <span
                                key={m.mes}
                                className="crece w-2.5 bg-[#2f6bff]"
                                style={{ height: `${(m.gasto / max) * 100}%` }}
                            />
                        ))}
                    </div>
                </div>
                <p className="max-w-[40ch] px-5 pb-6 text-white/70">
                    Doce meses de movimientos inventados, ya categorizados. Es
                    solo para ti y se borra a las 24 horas.
                </p>
                {p.demo ? (
                    <button
                        type="button"
                        onClick={entrarDemo}
                        className="flex h-12 items-center justify-between rounded-md bg-[#2f6bff] pr-1 pl-5 font-medium transition hover:bg-[#4b80ff]"
                    >
                        Probar la cuenta de ejemplo
                        <Flecha />
                    </button>
                ) : (
                    <Link
                        href="/login"
                        className="flex h-12 items-center justify-between rounded-md bg-[#2f6bff] pr-1 pl-5 font-medium"
                    >
                        Entrar
                        <Flecha />
                    </Link>
                )}
            </article>
            <article className="group relative flex min-h-[380px] flex-col overflow-hidden rounded-lg bg-[#161618] p-3 md:min-h-[460px]">
                <div className="flex flex-1 flex-col items-start justify-between gap-6 p-5 sm:flex-row">
                    <h3
                        className={`${TITULO} text-[clamp(32px,3vw,44px)] leading-none text-white/35 transition-colors group-hover:text-white`}
                    >
                        Con tu
                        <br />
                        extracto
                    </h3>
                    <div
                        className="flota w-44 rounded-md border border-white/15 bg-black p-3 font-mono text-[11px] text-white/70"
                        aria-hidden="true"
                    >
                        <p className="text-white">movimientos.xlsx</p>
                        <p className="mt-1">312 filas · 48 KB</p>
                        <span className="mt-3 block h-1 overflow-hidden bg-white/10">
                            <span className="barrido block h-full w-1/3 bg-[#2f6bff]" />
                        </span>
                    </div>
                </div>
                <p className="max-w-[40ch] px-5 pb-6 text-white/70">
                    Descarga el extracto desde la web de tu banco, en CSV o
                    Excel, y súbelo. El archivo se lee y se borra.
                </p>
                <Link
                    href="/register"
                    className="flex h-12 items-center justify-between rounded-md bg-[#2f6bff] pr-1 pl-5 font-medium transition hover:bg-[#4b80ff]"
                >
                    Crear tu cuenta
                    <Flecha />
                </Link>
            </article>
        </section>
    );
}

function Flecha() {
    return (
        <span className="flex size-10 items-center justify-center rounded bg-white/15 transition-transform group-hover:translate-x-0.5">
            <svg
                viewBox="0 0 24 24"
                className="size-4"
                fill="none"
                stroke="currentColor"
                strokeWidth="2.4"
                aria-hidden="true"
            >
                <path d="M4 12h15M13 6l6 6-6 6" />
            </svg>
        </span>
    );
}

/** De dónde salen las cifras públicas: el INE y el BCE, con sus sedes. */
function Fuentes() {
    return (
        <section id="fuentes" className={`${MARGEN} pt-40`}>
            <div className="grid gap-6 md:grid-cols-12 md:items-end">
                <h2
                    className={`${TITULO} text-[clamp(36px,4.6vw,68px)] leading-[1] md:col-span-7`}
                >
                    Con datos públicos, no con suposiciones.
                </h2>
                <p className="text-[17px] text-white/70 md:col-span-5">
                    Countit compara tus gastos con la inflación oficial y valora
                    tus ahorros con los tipos del Banco Central Europeo. Sin
                    claves ni cuentas de terceros.
                </p>
            </div>
            <div className="mt-12 grid gap-3 md:grid-cols-2">
                {(
                    [
                        [
                            fotoIne,
                            'Fachada de colores de la sede del Instituto Nacional de Estadística en Madrid',
                            'Instituto Nacional de Estadística',
                            'Tu inflación frente al IPC: qué subió en tu cesta y qué en la de todos.',
                        ],
                        [
                            fotoBce,
                            'Torre del Banco Central Europeo junto al río Meno, en Fráncfort, al amanecer',
                            'Banco Central Europeo',
                            'Euríbor para tu hipoteca y tipos de cambio para lo que tengas fuera del euro.',
                        ],
                    ] as const
                ).map(([src, alt, nombre, texto]) => (
                    <article key={nombre}>
                        <Foto
                            src={src}
                            alt={alt}
                            className="h-[380px] md:h-[460px]"
                        />
                        <div className="flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1 border-b border-white/12 py-5">
                            <h3 className="text-[22px] font-medium tracking-tight">
                                {nombre}
                            </h3>
                            <p className="max-w-[40ch] text-white/65">
                                {texto}
                            </p>
                        </div>
                    </article>
                ))}
            </div>
        </section>
    );
}

/** Privacidad, en blanco: el extracto inclinado y lo que nunca se guarda. */
function Privacidad() {
    const filas = [
        ['02/10', 'MERCADONA VALENCIA', '-48,32'],
        ['03/10', 'NOMINA OCTUBRE', '+1.940,00'],
        ['05/10', 'IBERDROLA CLIENTES', '-61,07'],
        ['07/10', 'BIZUM A LUCIA', '-15,00'],
        ['09/10', 'NETFLIX.COM', '-12,99'],
        ['12/10', 'BAR MANOLO', '-12,40'],
    ];

    return (
        <section className="mt-40 bg-white py-28 text-black md:py-36">
            <div
                className={`${MARGEN} grid items-center gap-16 md:grid-cols-2`}
            >
                <div>
                    <h2
                        className={`${TITULO} text-[clamp(40px,5.4vw,80px)] leading-[0.98]`}
                    >
                        Sin las claves de tu banco.
                    </h2>
                    <p className="mt-6 max-w-[42ch] text-[18px] text-black/65">
                        Nunca te pide usuario ni contraseña. El archivo se lee y
                        se borra; no se guarda el IBAN ni la tarjeta. Borrar tu
                        cuenta lo borra todo.
                    </p>
                    <div className="mt-8 flex flex-wrap gap-3">
                        <Link href="/privacidad" className={BOTON_AZUL}>
                            Leer la privacidad
                        </Link>
                        <a
                            href="https://github.com/Ramizzz8/countit"
                            className="inline-flex h-11 items-center rounded-md bg-black px-5 text-[15px] font-medium text-white transition hover:bg-black/80"
                        >
                            Ver el código
                        </a>
                    </div>
                </div>
                <div
                    className="flex justify-center [perspective:1400px]"
                    aria-hidden="true"
                >
                    <div className="flota w-full max-w-[460px] [transform:rotateX(52deg)_rotateZ(-38deg)] [transform-style:preserve-3d]">
                        <div className="rounded-md border border-[#2f6bff]/40 bg-[#0b1020] p-4 font-mono text-[12px] text-white/75 shadow-[0_60px_80px_-30px_rgba(10,20,60,.55)]">
                            <p className="mb-3 flex items-center gap-2 text-white">
                                <span className="size-2.5 rounded-full bg-[#2f6bff]" />
                                extracto_octubre.csv
                            </p>
                            {filas.map(([f, c, i]) => (
                                <p
                                    key={c}
                                    className="grid grid-cols-[52px_1fr_80px] border-t border-white/10 py-2"
                                >
                                    <span>{f}</span>
                                    <span className="truncate">{c}</span>
                                    <span className="text-right">{i}</span>
                                </p>
                            ))}
                        </div>
                    </div>
                </div>
            </div>
        </section>
    );
}

const PREGUNTAS: [string, string][] = [
    [
        '¿Tengo que dar acceso a mi banco?',
        'No. Countit nunca te pide usuario ni contraseña del banco. Descargas el extracto desde la web de tu banco y lo subes tú.',
    ],
    [
        '¿Qué bancos funcionan?',
        'Cualquiera que exporte los movimientos en CSV o Excel (.xlsx). Si una columna no se reconoce, la eliges tú en la vista previa y Countit lo recuerda.',
    ],
    [
        '¿Qué pasa con el archivo?',
        'Se lee y se borra. Solo se guardan los movimientos: fecha, concepto, importe y saldo. Nunca el IBAN completo ni números de tarjeta.',
    ],
    [
        '¿Y si subo dos veces el mismo extracto?',
        'No se duplica nada. Cada movimiento tiene una huella, y dos cargos iguales el mismo día siguen siendo dos.',
    ],
    [
        '¿Cómo sabe la categoría?',
        'Con reglas: si el concepto contiene MERCADONA, es Alimentación. Trae más de cien de partida y aprende las tuyas cuando corriges algo. No usa IA.',
    ],
    [
        '¿Puedo borrarlo todo?',
        'Sí. Al borrar tu cuenta se borran a la vez tus cuentas, movimientos y reglas. La cuenta de ejemplo se borra sola a las 24 horas.',
    ],
];

function Preguntas() {
    return (
        <section
            id="preguntas"
            className={`${MARGEN} grid gap-10 py-36 md:grid-cols-12`}
        >
            <h2
                className={`${TITULO} text-[clamp(36px,4.6vw,68px)] leading-[1] md:sticky md:top-28 md:col-span-4 md:self-start`}
            >
                Preguntas
            </h2>
            <div className="border-t border-white/15 md:col-span-8">
                {PREGUNTAS.map(([q, r], i) => (
                    <details
                        key={q}
                        name="preguntas"
                        open={i === 0}
                        className="group border-b border-white/15"
                    >
                        <summary className="flex min-h-[80px] cursor-pointer list-none items-center justify-between gap-6 text-[21px] font-medium tracking-tight transition-colors hover:text-[#7aa2ff]">
                            {q}
                            <span
                                aria-hidden="true"
                                className="relative flex size-8 shrink-0 items-center justify-center rounded bg-white/8 text-[#2f6bff] transition-colors group-open:bg-[#2f6bff] group-open:text-white"
                            >
                                <span className="absolute h-0.5 w-3.5 bg-current" />
                                <span className="absolute h-3.5 w-0.5 bg-current transition-transform duration-300 group-open:rotate-90" />
                            </span>
                        </summary>
                        <p className="max-w-[56ch] pb-7 text-[17px] text-white/70">
                            {r}
                        </p>
                    </details>
                ))}
            </div>
        </section>
    );
}

/** Cierre: barras del año que crecen al llegar y la invitación a probar. */
function Final(p: Props) {
    const barras = [...p.ano]
        .reduce<number[]>((acc, v, i) => {
            acc[Math.floor(i / 7)] = (acc[Math.floor(i / 7)] ?? 0) + v;

            return acc;
        }, [])
        .slice(-52);
    const max = Math.max(...barras, 1);

    return (
        <section className="relative overflow-hidden border-t border-white/10">
            <div
                className="absolute inset-x-0 bottom-0 flex h-[78%] items-end gap-[3px] px-2 opacity-60"
                aria-hidden="true"
            >
                {barras.map((v, i) => (
                    <span
                        key={i}
                        className="crece flex-1 bg-gradient-to-t from-[#2f6bff]/70 to-[#2f6bff]/0"
                        style={{ height: `${(v / max) * 100}%` }}
                    />
                ))}
            </div>
            <div className={`${MARGEN} relative py-40 text-center`}>
                <h2
                    className={`${TITULO} mx-auto max-w-[18ch] text-[clamp(36px,4.6vw,68px)] leading-[1]`}
                >
                    Prueba con el año de Marta antes de subir el tuyo.
                </h2>
                <div className="mt-9 flex flex-wrap justify-center gap-3">
                    {p.demo && (
                        <button
                            type="button"
                            onClick={entrarDemo}
                            className={BOTON_AZUL}
                        >
                            Probar la cuenta de ejemplo
                        </button>
                    )}
                    <Link href="/register" className={BOTON_BLANCO}>
                        Crear tu cuenta
                    </Link>
                </div>
            </div>
        </section>
    );
}

function Pie() {
    return (
        <footer className="bg-[#2f6bff] text-white">
            <div className={`${MARGEN} grid gap-12 py-20 md:grid-cols-12`}>
                <div className="md:col-span-5">
                    <AppLogoIcon className="size-14 fill-white" />
                    <p className="mt-6 max-w-[24ch] text-[22px] leading-snug font-medium tracking-tight">
                        Finanzas personales sin conectar tu banco.
                    </p>
                </div>
                <nav className="grid grid-cols-2 gap-8 text-[15px] sm:grid-cols-3 md:col-span-7">
                    <div>
                        <p className="text-white/65">Producto</p>
                        <ul className="mt-3 space-y-2">
                            <li>
                                <a href="#que" className="hover:underline">
                                    Qué hace
                                </a>
                            </li>
                            <li>
                                <a
                                    href="#preguntas"
                                    className="hover:underline"
                                >
                                    Preguntas
                                </a>
                            </li>
                            <li>
                                <Link
                                    href="/privacidad"
                                    className="hover:underline"
                                >
                                    Privacidad
                                </Link>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <p className="text-white/65">Datos</p>
                        <ul className="mt-3 space-y-2">
                            <li>
                                <a
                                    href="https://www.ine.es"
                                    className="hover:underline"
                                >
                                    INE
                                </a>
                            </li>
                            <li>
                                <a
                                    href="https://data.ecb.europa.eu"
                                    className="hover:underline"
                                >
                                    Banco Central Europeo
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div>
                        <p className="text-white/65">Proyecto</p>
                        <ul className="mt-3 space-y-2">
                            <li>
                                <a
                                    href="https://github.com/Ramizzz8/countit"
                                    className="hover:underline"
                                >
                                    Código en GitHub
                                </a>
                            </li>
                            <li>
                                <a
                                    href="mailto:hola@andresrami.com"
                                    className="break-all hover:underline"
                                >
                                    hola@andresrami.com
                                </a>
                            </li>
                        </ul>
                    </div>
                </nav>
            </div>
            <div
                className={`${MARGEN} border-t border-white/20 py-6 text-[12px] text-white/70`}
            >
                <p>
                    Una web personal de Andrés Ramírez. Fotos de Wikimedia
                    Commons:{' '}
                    {CREDITOS.map(([que, autor, licencia], i) => (
                        <span key={que}>
                            {que}, {autor} ({licencia})
                            {i < CREDITOS.length - 1 ? ' · ' : '.'}
                        </span>
                    ))}
                </p>
            </div>
        </footer>
    );
}
