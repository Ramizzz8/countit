import { Head, Link, router } from '@inertiajs/react';
import { lazy, Suspense, useEffect, useState } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';
import type { Mes } from '@/components/landing/ciudad-3d';
import { euros, fecha } from '@/lib/dinero';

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
    const [elegido, setElegido] = useState(
        Math.max(0, p.resumenMensual.length - 1),
    );
    const tresD = useTresD();
    const m = p.resumenMensual[elegido];
    const media =
        p.resumenMensual.reduce((s, x) => s + x.gasto, 0) /
        p.resumenMensual.length;

    return (
        <>
            <Head title="Tus finanzas, por fin legibles">
                <meta
                    name="description"
                    content="Sube el extracto de tu banco en CSV o Excel y mira a dónde va cada euro, sin dar acceso a tu banco."
                />
            </Head>
            <div className="min-h-screen overflow-x-clip bg-background text-foreground">
                <header
                    className={`${MARGEN} flex h-[76px] items-center justify-between`}
                >
                    <Link
                        href="/"
                        className="flex items-center gap-2 text-lg font-semibold tracking-tight"
                    >
                        <AppLogoIcon className="size-5 fill-current" />
                        Countit
                    </Link>
                    <nav className="flex items-center gap-6 text-[15px] text-muted-foreground">
                        <a
                            href="#como"
                            className="hidden hover:text-foreground sm:inline"
                        >
                            Cómo funciona
                        </a>
                        <a
                            href="#preguntas"
                            className="hidden hover:text-foreground sm:inline"
                        >
                            Preguntas
                        </a>
                        <Link
                            href={p.dentro ? '/resumen' : '/login'}
                            className="text-foreground hover:underline"
                        >
                            {p.dentro ? 'Ir a tu panel' : 'Entrar'}
                        </Link>
                    </nav>
                </header>

                {/* Portada: el titular a un lado y, al otro, el escenario con la lectura del mes arriba y la ciudad debajo. */}
                <section
                    className={`${MARGEN} grid gap-10 pt-6 lg:grid-cols-12 lg:items-center lg:gap-8 lg:pt-4`}
                >
                    <div className="lg:col-span-5">
                        <h1 className="max-w-[12ch] text-[clamp(44px,4.8vw,76px)] leading-[1.02] font-semibold tracking-tight">
                            Tu dinero, por fin legible.
                        </h1>
                        <p className="mt-6 max-w-[40ch] text-lg text-muted-foreground">
                            Sube el extracto de tu banco en CSV o Excel y mira a
                            dónde va cada euro. Sin dar acceso a tu banco.
                        </p>
                        <div className="mt-8 flex flex-wrap items-center gap-5">
                            {p.demo && (
                                <button
                                    type="button"
                                    onClick={entrarDemo}
                                    className="h-11 rounded-md bg-primary px-5 font-medium text-primary-foreground transition hover:bg-white active:translate-y-px"
                                >
                                    Probar la cuenta de ejemplo
                                </button>
                            )}
                            <Link
                                href="/register"
                                className="text-[15px] underline underline-offset-4 hover:text-white"
                            >
                                Crear tu cuenta
                            </Link>
                        </div>
                    </div>

                    <div
                        className="flex h-[600px] min-w-0 flex-col bg-[#16243a] lg:col-span-7 lg:h-[clamp(540px,calc(100svh-110px),720px)]"
                        style={{
                            clipPath:
                                'polygon(56px 0, 100% 0, 100% 100%, 0 100%, 0 56px)',
                        }}
                    >
                        <div
                            data-ui
                            className="px-5 pt-14 text-[13px] sm:px-8 sm:pt-8 sm:pl-16"
                        >
                            <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                                <div>
                                    <p className="text-white/60">
                                        El año de Marta · cuenta de ejemplo
                                    </p>
                                    <p className="mt-1 text-lg font-semibold first-letter:uppercase">
                                        {nombreMes(m.mes)}
                                    </p>
                                </div>
                                <dl className="flex gap-6">
                                    <div>
                                        <dt className="text-white/60">
                                            Gastado
                                        </dt>
                                        <dd className="cifra text-lg">
                                            {euros(m.gasto)}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt className="text-white/60">
                                            {m.ahorro >= 0
                                                ? 'Ahorrado'
                                                : 'Faltó'}
                                        </dt>
                                        <dd
                                            className={`cifra text-lg ${m.ahorro >= 0 ? 'text-positive' : 'text-negative'}`}
                                        >
                                            {conSigno(m.ahorro)}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                            <p className="mt-2 text-white/60">
                                {m.gasto > media ? 'Por encima' : 'Por debajo'}{' '}
                                de su media mensual ({euros(Math.round(media))}
                                ).
                            </p>
                            <div
                                className="mt-3 grid grid-cols-12 gap-0.5"
                                role="group"
                                aria-label="Elegir mes"
                            >
                                {p.resumenMensual.map((x, i) => (
                                    <button
                                        key={x.mes}
                                        type="button"
                                        onClick={() => setElegido(i)}
                                        onMouseEnter={() => setElegido(i)}
                                        aria-pressed={i === elegido}
                                        aria-label={nombreMes(x.mes)}
                                        className={`cifra h-7 border-b text-[11px] uppercase transition-colors ${i === elegido ? 'border-[var(--linea)] text-foreground' : 'border-white/10 text-white/50 hover:text-foreground'}`}
                                    >
                                        {
                                            NOMBRES_MES[
                                                Number(x.mes.slice(5, 7)) - 1
                                            ][0]
                                        }
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="relative min-h-0 flex-1">
                            {tresD ? (
                                <Suspense fallback={null}>
                                    <Ciudad3D
                                        meses={p.resumenMensual}
                                        elegido={elegido}
                                        alElegir={setElegido}
                                    />
                                </Suspense>
                            ) : (
                                <BarrasFijas
                                    meses={p.resumenMensual}
                                    elegido={elegido}
                                />
                            )}
                        </div>
                        <p className="px-5 pb-4 text-right text-[13px] text-white/60 sm:px-8">
                            Altura: lo gastado cada mes · franja verde: lo
                            ahorrado
                        </p>
                    </div>
                </section>

                <Funciones {...p} />
                <ComoFunciona {...p} />

                <section
                    className={`${MARGEN} flex flex-wrap items-center justify-between gap-x-10 gap-y-4 py-32`}
                >
                    <p className="text-lg text-muted-foreground">
                        Con datos públicos de
                    </p>
                    <p className="text-[22px] font-semibold">
                        Instituto Nacional de Estadística
                    </p>
                    <p className="text-[22px] font-semibold">
                        Banco Central Europeo
                    </p>
                </section>

                <Preguntas />

                <section className={`${MARGEN} py-28`}>
                    <h2 className="max-w-[24ch] text-[clamp(28px,3vw,36px)] leading-tight font-semibold tracking-tight">
                        Prueba con el año de Marta antes de subir el tuyo.
                    </h2>
                    <div className="mt-8 flex flex-wrap items-center gap-5">
                        {p.demo && (
                            <button
                                type="button"
                                onClick={entrarDemo}
                                className="h-11 rounded-md bg-primary px-5 font-medium text-primary-foreground transition hover:bg-white active:translate-y-px"
                            >
                                Probar la cuenta de ejemplo
                            </button>
                        )}
                        <Link
                            href="/register"
                            className="text-[15px] underline underline-offset-4"
                        >
                            Crear tu cuenta
                        </Link>
                    </div>
                    <p className="mt-4 text-[15px] text-muted-foreground">
                        La cuenta de ejemplo es solo para ti y se borra sola en
                        24 horas.
                    </p>
                </section>

                <Pie />
            </div>
        </>
    );
}

/** Sin 3D (móvil, sin WebGL o con «reducir movimiento»): las mismas 12 columnas, planas. */
function BarrasFijas({ meses, elegido }: { meses: Mes[]; elegido: number }) {
    const maximo = Math.max(
        ...meses.map((m) => m.gasto + Math.max(0, m.ahorro)),
        1,
    );

    return (
        <div className="absolute inset-x-5 top-6 bottom-3 flex items-end gap-1.5 sm:inset-x-8">
            {meses.map((m, i) => (
                <div
                    key={m.mes}
                    className="flex h-full flex-1 flex-col justify-end"
                >
                    {m.ahorro > 0 && (
                        <div
                            className="bg-positive"
                            style={{ height: `${(m.ahorro / maximo) * 100}%` }}
                        />
                    )}
                    <div
                        className={`border border-[#4a8ad6]/60 ${i === elegido ? 'bg-[#2f5f99]' : 'bg-[#1c2a3d]'}`}
                        style={{ height: `${(m.gasto / maximo) * 100}%` }}
                    />
                </div>
            ))}
        </div>
    );
}

function Celda({
    titulo,
    texto,
    children,
}: {
    titulo: string;
    texto: string;
    children: React.ReactNode;
}) {
    return (
        <article className="aparece flex min-w-0 flex-col overflow-hidden rounded-md bg-card md:min-h-[400px]">
            <div className="p-6">
                <h3 className="text-[17px] font-medium">{titulo}</h3>
                <p className="mt-2 max-w-[36ch] text-[15px] text-muted-foreground">
                    {texto}
                </p>
            </div>
            <div className="mt-auto px-5">
                <div
                    data-ui
                    className="overflow-hidden rounded-t-md border border-b-0 border-white/10 bg-background text-[13px]"
                >
                    {children}
                </div>
            </div>
        </article>
    );
}

function Funciones(p: Props) {
    const max = Math.max(...p.mes.categorias.map((c) => c.total), 1);
    const dias = new Map(p.dias);
    const valores = [...dias.values()].sort((a, b) => a - b);
    const tope = valores[Math.floor(valores.length * 0.9)] ?? 1;
    const tonos = ['#1b2433', '#1f3a60', '#245690', '#2f72bd', '#3987e5'];
    const hoy = new Date();
    const inicio = new Date(hoy);
    inicio.setDate(hoy.getDate() - 7 * 15 - ((hoy.getDay() + 6) % 7));

    return (
        <section id="que" className={`${MARGEN} pt-36`}>
            <h2 className="mb-14 text-[clamp(32px,3vw,40px)] font-semibold tracking-tight">
                Lo que hace con tu extracto
            </h2>
            <div className="grid gap-2 md:grid-cols-3">
                <Celda
                    titulo="Lee cualquier banco"
                    texto="Adivina qué columna es la fecha, el concepto y el importe, entiende «1.234,56-» y recuerda el formato de tu banco."
                >
                    <div>
                        <div className="grid grid-cols-[1fr_1.6fr_1fr] border-b border-white/10">
                            {['Fecha', 'Concepto', 'Importe'].map((c, i) => (
                                <span
                                    key={c}
                                    className={`px-3 py-2 ${i === 1 ? 'shadow-[inset_0_-1px_0_var(--linea)]' : ''}`}
                                >
                                    {c}{' '}
                                    <span className="text-muted-foreground">
                                        ▾
                                    </span>
                                </span>
                            ))}
                        </div>
                        {p.ejemplos.slice(0, 3).map((e) => (
                            <div
                                key={e.concepto}
                                className="grid grid-cols-[1fr_1.6fr_1fr] text-muted-foreground"
                            >
                                <span className="cifra px-3 py-1.5">
                                    {fecha(e.fecha)}
                                </span>
                                <span className="truncate px-3 py-1.5">
                                    {e.concepto}
                                </span>
                                <span className="cifra px-3 py-1.5">
                                    {(e.importe / 100)
                                        .toFixed(2)
                                        .replace('.', ',')}
                                </span>
                            </div>
                        ))}
                    </div>
                </Celda>

                <Celda
                    titulo="Categoriza solo"
                    texto="Más de cien reglas de comercios españoles de partida. Lo que no reconoce queda a la vista para que lo corrijas."
                >
                    <ul>
                        {p.ejemplos.map((e) => (
                            <li
                                key={e.concepto}
                                className="flex items-center justify-between gap-3 border-t border-white/10 px-4 py-2.5 first:border-t-0"
                            >
                                <span className="min-w-0 truncate">
                                    {e.concepto}
                                </span>
                                <span
                                    className={`shrink-0 rounded px-2 py-0.5 ${e.categoria ? 'bg-muted text-muted-foreground' : 'bg-warning/15 text-warning'}`}
                                >
                                    {e.categoria ?? 'Sin categoría'}
                                </span>
                            </li>
                        ))}
                    </ul>
                </Celda>

                <Celda
                    titulo="Aprende de ti"
                    texto="Corriges un movimiento y te propone la regla para todos los parecidos. Nunca toca lo que pusiste a mano."
                >
                    <div className="p-4">
                        <p>
                            Hay 11 movimientos más con «
                            <code className="font-mono">MANOLO</code>».
                            ¿Ponerlos también en Restaurantes y viajes?
                        </p>
                        <span className="mt-3 inline-block rounded-md bg-primary px-3 py-1.5 font-medium text-primary-foreground">
                            Sí, crear la regla
                        </span>
                    </div>
                </Celda>

                <Celda
                    titulo="A dónde fue el dinero"
                    texto={`Así gastó Marta en ${p.mes.etiqueta}: ${euros(p.mes.gastos)} en total y ${conSigno(p.mes.ahorro)} de ahorro.`}
                >
                    <ul className="space-y-2 px-4 pt-3 pb-4">
                        {p.mes.categorias.map((c) => (
                            <li
                                key={c.etiqueta}
                                className="grid grid-cols-[1fr_auto] items-center gap-x-3 gap-y-1"
                            >
                                <span>{c.etiqueta}</span>
                                <span className="cifra text-muted-foreground">
                                    {euros(c.total)}
                                </span>
                                <span className="col-span-2 h-1.5 bg-muted">
                                    <span
                                        className="block h-full bg-[#3987e5]"
                                        style={{
                                            width: `${(c.total / max) * 100}%`,
                                        }}
                                    />
                                </span>
                            </li>
                        ))}
                    </ul>
                </Celda>

                <Celda
                    titulo="Cada día, a la vista"
                    texto="El gasto de cada día como un calendario: los fines de semana y los días de compra grande saltan solos."
                >
                    <div className="grid grid-flow-col grid-cols-[repeat(16,minmax(0,1fr))] grid-rows-7 gap-[3px] p-3">
                        {Array.from({ length: 16 * 7 }, (_, i) => {
                            const d = new Date(inicio);
                            d.setDate(inicio.getDate() + i);
                            const iso = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                            const v = dias.get(iso) ?? 0;
                            const nivel =
                                v === 0
                                    ? 0
                                    : Math.min(
                                          4,
                                          1 + Math.floor((v / tope) * 3),
                                      );

                            return d > hoy ? (
                                <span key={iso} className="aspect-square" />
                            ) : (
                                <span
                                    key={iso}
                                    title={`${fecha(iso)}: ${euros(v)}`}
                                    className="aspect-square rounded-[2px]"
                                    style={{
                                        background: v
                                            ? tonos[nivel]
                                            : '#1b1a1f',
                                    }}
                                />
                            );
                        })}
                    </div>
                </Celda>

                <Celda
                    titulo="Saldos que cuadran"
                    texto="Si tu extracto trae saldo, manda el del banco. Y si entre dos extractos falta algo, te lo dice."
                >
                    <div className="p-4">
                        <p className="font-medium">
                            El saldo del banco no cuadra en este tramo.
                        </p>
                        <p className="mt-1 text-muted-foreground">
                            Entre el 03/02 y el 01/03 faltan movimientos
                            (diferencia <span className="cifra">-30,00 €</span>
                            ).
                        </p>
                        <p className="mt-3 flex justify-between border-t border-white/10 pt-3">
                            <span className="text-muted-foreground">
                                Cuenta nómina
                            </span>
                            <span className="cifra">4.949,31 €</span>
                        </p>
                    </div>
                </Celda>
            </div>
        </section>
    );
}

function ComoFunciona(p: Props) {
    const mesTitulo =
        p.mes.etiqueta.charAt(0).toUpperCase() + p.mes.etiqueta.slice(1);

    return (
        <section id="como" className={`${MARGEN} pt-36`}>
            <div className="mx-auto max-w-[760px]">
                <h2 className="mb-14 text-[28px] font-semibold tracking-tight">
                    Tres pasos
                </h2>
                <ol className="space-y-[88px]">
                    <li className="aparece">
                        <p className="text-xl font-medium">
                            Primero, descarga el extracto desde tu banco.
                        </p>
                        <div className="mt-4 flex max-w-[760px] justify-between rounded-md bg-card p-5 text-[15px]">
                            <span>movimientos_octubre.xlsx</span>
                            <span className="cifra text-muted-foreground">
                                48 KB
                            </span>
                        </div>
                        <div
                            data-ui
                            className="mt-4 max-w-[704px] rounded-md border border-white/10 p-4 text-[13px] md:ml-14"
                        >
                            <p>
                                <span className="cifra">312</span> filas leídas
                                · <span className="cifra">2</span> no se
                                pudieron leer
                            </p>
                            <p className="mt-1 text-muted-foreground">
                                Fila 6: fecha no válida «31/02/2026». Fila 214:
                                falta el importe.
                            </p>
                        </div>
                    </li>
                    <li className="aparece">
                        <p className="text-xl font-medium">
                            Después, confirma las columnas.
                        </p>
                        <div className="mt-4 max-w-[760px] rounded-md bg-card p-5 text-[15px]">
                            Fecha → <b>F. operación</b> · Concepto →{' '}
                            <b>Concepto</b> · Importe → <b>Importe</b>
                        </div>
                        <div
                            data-ui
                            className="mt-4 max-w-[704px] rounded-md border border-white/10 p-4 text-[13px] md:ml-14"
                        >
                            <p>
                                <span className="cifra">298</span> movimientos
                                nuevos, <span className="cifra">12</span> ya
                                estaban.
                            </p>
                            <p className="mt-1 text-muted-foreground">
                                La próxima vez que subas un extracto de este
                                banco, las columnas ya vendrán puestas.
                            </p>
                        </div>
                    </li>
                    <li className="aparece">
                        <p className="text-xl font-medium">
                            Por último, mira tu mes.
                        </p>
                        <div
                            data-ui
                            className="mt-4 grid w-full gap-4 rounded-md bg-card p-6 sm:grid-cols-3"
                        >
                            {(
                                [
                                    ['Ingresos', euros(p.mes.ingresos), ''],
                                    ['Gastos', euros(-p.mes.gastos), ''],
                                    [
                                        p.mes.ahorro >= 0
                                            ? 'Ahorro'
                                            : 'Déficit',
                                        conSigno(p.mes.ahorro),
                                        p.mes.ahorro >= 0
                                            ? 'text-positive'
                                            : 'text-negative',
                                    ],
                                ] as const
                            ).map(([t, v, c]) => (
                                <div key={t}>
                                    <p className="text-[13px] text-muted-foreground">
                                        {t}
                                    </p>
                                    <p
                                        className={`cifra mt-1 text-2xl font-semibold ${c}`}
                                    >
                                        {v}
                                    </p>
                                </div>
                            ))}
                            <p className="text-[13px] text-muted-foreground sm:col-span-3">
                                {mesTitulo} de Marta. En el panel lo ves como un
                                flujo que va de la nómina a cada categoría.
                            </p>
                        </div>
                    </li>
                </ol>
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
            className={`${MARGEN} grid gap-10 md:grid-cols-12`}
        >
            <h2 className="text-[clamp(32px,4vw,52px)] leading-tight font-semibold tracking-tight md:sticky md:top-24 md:col-span-4 md:self-start">
                Preguntas
            </h2>
            <div className="space-y-2 md:col-span-8">
                {PREGUNTAS.map(([q, r], i) => (
                    <details
                        key={q}
                        name="preguntas"
                        open={i === 0}
                        className="group rounded-md bg-card open:bg-[#16243a]"
                    >
                        <summary className="flex min-h-[72px] cursor-pointer list-none items-center justify-between gap-6 px-6 text-xl font-medium">
                            {q}
                            <span
                                aria-hidden="true"
                                className="relative size-4 shrink-0"
                            >
                                <span className="absolute top-1/2 left-0 h-[3px] w-4 -translate-y-1/2 bg-current" />
                                <span className="absolute top-0 left-1/2 h-4 w-[3px] -translate-x-1/2 bg-current transition-transform group-open:rotate-90" />
                            </span>
                        </summary>
                        <p className="max-w-[52ch] px-6 pb-6 text-[17px] text-white/80">
                            {r}
                        </p>
                    </details>
                ))}
            </div>
        </section>
    );
}

function Pie() {
    return (
        <footer className="grid gap-2 p-2 md:grid-cols-12">
            <div className="flex min-h-[220px] flex-col justify-between rounded-md bg-card p-6 md:col-span-4">
                <p className="text-2xl leading-snug">
                    Finanzas personales sin conectar tu banco.
                </p>
                <p className="text-[13px] text-muted-foreground">
                    Una web personal de Andrés Ramírez. Datos públicos del INE y
                    del BCE.
                </p>
            </div>
            <nav className="rounded-md bg-card p-6 text-base md:col-span-3">
                <ul className="space-y-2">
                    <li>
                        <a href="#como" className="hover:underline">
                            Cómo funciona
                        </a>
                    </li>
                    <li>
                        <a href="#preguntas" className="hover:underline">
                            Preguntas
                        </a>
                    </li>
                    <li>
                        <Link href="/privacidad" className="hover:underline">
                            Privacidad
                        </Link>
                    </li>
                    <li>
                        <a
                            href="https://github.com/Ramizzz8/countit"
                            className="hover:underline"
                        >
                            Código en GitHub
                        </a>
                    </li>
                </ul>
            </nav>
            <div className="rounded-md bg-card p-6 md:col-span-2">
                <p className="text-muted-foreground">Hecho en</p>
                <p className="mt-1 text-lg">España</p>
            </div>
            <div className="flex flex-col justify-end rounded-md bg-card p-6 md:col-span-3">
                <a
                    href="mailto:hola@andresrami.com"
                    className="text-lg break-all hover:underline lg:text-xl"
                >
                    hola@andresrami.com
                </a>
            </div>
            <div className="flex min-h-[200px] items-center justify-center rounded-md bg-card text-foreground md:col-span-8 md:min-h-[320px]">
                <span className="text-[clamp(64px,9vw,140px)] font-semibold tracking-tight">
                    Countit
                </span>
            </div>
            <button
                type="button"
                onClick={entrarDemo}
                className="group relative flex min-h-[200px] flex-col justify-between rounded-md bg-[#4a8ad6] p-6 text-left text-[clamp(44px,5.2vw,76px)] leading-[1.02] font-semibold tracking-tight text-white md:col-span-4 md:min-h-[320px]"
            >
                Probar el año de Marta
                <svg
                    viewBox="0 0 48 48"
                    className="mt-4 size-16 shrink-0 self-end transition-transform group-hover:translate-x-1"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="4"
                    aria-hidden="true"
                >
                    <path d="M8 24h30M26 12l12 12-12 12" />
                </svg>
            </button>
        </footer>
    );
}
