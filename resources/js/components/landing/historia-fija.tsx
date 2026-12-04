import { useEffect, useRef, useState } from 'react';
import { euros, fecha } from '@/lib/dinero';

type Ejemplo = {
    fecha: string;
    concepto: string;
    importe: number;
    categoria: string | null;
};
type Props = {
    ejemplos: Ejemplo[];
    mes: {
        etiqueta: string;
        gastos: number;
        categorias: { etiqueta: string; total: number }[];
    };
};

/** Las cuatro esquinas con «+» de los marcos de la portada. */
export function Cruces({
    className = 'text-white/60',
}: {
    className?: string;
}) {
    return (
        <span aria-hidden="true" className={className}>
            {[
                'top-2 left-2.5',
                'top-2 right-2.5',
                'bottom-2 left-2.5',
                'bottom-2 right-2.5',
            ].map((p) => (
                <span
                    key={p}
                    className={`pointer-events-none absolute ${p} font-mono text-sm leading-none`}
                >
                    +
                </span>
            ))}
        </span>
    );
}

/** Paso de la historia (0…n-1) según cuánto se ha recorrido la sección. */
function usePaso(n: number) {
    const ref = useRef<HTMLElement>(null);
    const [paso, setPaso] = useState(0);
    useEffect(() => {
        const medir = () => {
            const el = ref.current;
            if (!el) {
                return;
            }
            const r = el.getBoundingClientRect();
            const recorrido = r.height - window.innerHeight;
            const k = recorrido > 0 ? -r.top / recorrido : 0;
            setPaso(Math.max(0, Math.min(n - 1, Math.floor(k * n))));
        };
        medir();
        window.addEventListener('scroll', medir, { passive: true });
        window.addEventListener('resize', medir);

        return () => {
            window.removeEventListener('scroll', medir);
            window.removeEventListener('resize', medir);
        };
    }, [n]);

    return [ref, paso] as const;
}

function pasos({ ejemplos, mes }: Props) {
    const max = Math.max(...mes.categorias.map((c) => c.total), 1);

    return [
        {
            titulo: 'Lee el extracto de cualquier banco.',
            texto: 'Adivina qué columna es la fecha, el concepto y el importe, entiende «1.234,56-» y recuerda el formato de tu banco.',
            ui: (
                <div className="text-[13px]">
                    <div className="relative grid grid-cols-[1fr_1.7fr_1fr] border-b border-black/10 font-medium">
                        {['Fecha', 'Concepto', 'Importe'].map((c) => (
                            <span key={c} className="px-3 py-2.5">
                                {c}
                            </span>
                        ))}
                        <span className="barrido absolute bottom-0 left-0 h-0.5 w-1/3 bg-[#2f6bff]" />
                    </div>
                    {ejemplos.map((e) => (
                        <div
                            key={e.concepto}
                            className="grid grid-cols-[1fr_1.7fr_1fr] border-b border-black/5 text-black/60"
                        >
                            <span className="cifra px-3 py-2">
                                {fecha(e.fecha)}
                            </span>
                            <span className="truncate px-3 py-2">
                                {e.concepto}
                            </span>
                            <span className="cifra px-3 py-2">
                                {(e.importe / 100).toFixed(2).replace('.', ',')}
                            </span>
                        </div>
                    ))}
                </div>
            ),
        },
        {
            titulo: 'Pone cada gasto en su sitio.',
            texto: 'Más de cien reglas de comercios españoles de partida. Lo que no reconoce queda a la vista para que lo corrijas.',
            ui: (
                <ul className="text-[13px]">
                    {ejemplos.map((e, i) => (
                        <li
                            key={e.concepto}
                            className="flex items-center justify-between gap-3 border-b border-black/5 px-4 py-3"
                        >
                            <span className="min-w-0 truncate">
                                {e.concepto}
                            </span>
                            <span
                                style={{ animationDelay: `${i * 120}ms` }}
                                className={`entra shrink-0 rounded-full px-2.5 py-0.5 ${e.categoria ? 'bg-[#2f6bff] text-white' : 'bg-amber-100 text-amber-800'}`}
                            >
                                {e.categoria ?? 'Sin categoría'}
                            </span>
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            titulo: 'Aprende cuando le corriges.',
            texto: 'Cambias un movimiento y te propone la regla para todos los parecidos. Nunca toca lo que pusiste a mano.',
            ui: (
                <div className="p-5 text-[14px]">
                    <p className="text-black/50">BAR MANOLO · 12,40 €</p>
                    <p className="mt-3 leading-snug">
                        Hay 11 movimientos más con «
                        <code className="font-mono">MANOLO</code>». ¿Ponerlos
                        también en Restaurantes y viajes?
                    </p>
                    <div className="mt-5 flex gap-2">
                        <span className="rounded-md bg-[#2f6bff] px-3 py-2 font-medium text-white">
                            Sí, crear la regla
                        </span>
                        <span className="rounded-md border border-black/15 px-3 py-2">
                            Solo este
                        </span>
                    </div>
                </div>
            ),
        },
        {
            titulo: 'Te dice a dónde fue el dinero.',
            texto: `Así gastó Marta en ${mes.etiqueta}: ${euros(mes.gastos)} en total.`,
            ui: (
                <ul className="space-y-3 p-5 text-[13px]">
                    {mes.categorias.map((c, i) => (
                        <li key={c.etiqueta}>
                            <div className="flex justify-between gap-3">
                                <span>{c.etiqueta}</span>
                                <span className="cifra text-black/60">
                                    {euros(c.total)}
                                </span>
                            </div>
                            <span className="mt-1 block h-2 bg-black/5">
                                <span
                                    className="entra block h-full origin-left bg-[#2f6bff]"
                                    style={{
                                        width: `${(c.total / max) * 100}%`,
                                        animationDelay: `${i * 80}ms`,
                                    }}
                                />
                            </span>
                        </li>
                    ))}
                </ul>
            ),
        },
        {
            titulo: 'Y cuadra con tu banco.',
            texto: 'Si el extracto trae saldo, manda el del banco. Si entre dos extractos falta algo, te lo dice.',
            ui: (
                <div className="p-5 text-[14px]">
                    <p className="flex items-center gap-2 font-medium">
                        <span className="size-2 rounded-full bg-amber-500" />
                        El saldo no cuadra en este tramo
                    </p>
                    <p className="mt-2 text-black/60">
                        Entre el 03/02 y el 01/03 faltan movimientos (diferencia{' '}
                        <span className="cifra">-30,00 €</span>).
                    </p>
                    <p className="mt-5 flex justify-between border-t border-black/10 pt-4">
                        <span className="text-black/60">Cuenta nómina</span>
                        <span className="cifra font-medium">4.949,31 €</span>
                    </p>
                </div>
            ),
        },
    ];
}

/**
 * «Lo que hace con tu extracto»: en pantallas anchas el marco se queda fijo y,
 * al bajar, el panel azul cambia de frase y el blanco enseña esa parte de la app.
 * En el móvil son bloques seguidos.
 */
export default function HistoriaFija(p: Props) {
    const lista = pasos(p);
    const [ref, paso] = usePaso(lista.length);

    return (
        <>
            <section
                ref={ref}
                id="que"
                aria-label="Lo que hace con tu extracto"
                className="relative hidden md:block"
                style={{ height: `${lista.length * 85 + 40}vh` }}
            >
                <div className="sticky top-[88px] mx-auto grid h-[calc(100svh-120px)] max-h-[760px] w-full max-w-[1320px] grid-cols-2 px-10">
                    <div className="relative flex flex-col overflow-hidden bg-[#2f6bff] p-10">
                        <Cruces className="text-white/80" />
                        <p className="text-center text-[14px] text-white/85">
                            Lo que hace con tu extracto
                        </p>
                        <div className="relative flex-1">
                            {lista.map((s, i) => (
                                <div
                                    key={s.titulo}
                                    aria-hidden={i !== paso}
                                    className={`absolute inset-0 flex flex-col items-center justify-center text-center transition-all duration-500 ease-out motion-reduce:transition-none ${i === paso ? 'translate-y-0 opacity-100' : i < paso ? '-translate-y-6 opacity-0' : 'translate-y-6 opacity-0'}`}
                                >
                                    <h3 className="max-w-[15ch] text-[clamp(32px,3.4vw,52px)] leading-[1.05] font-medium tracking-[-0.03em]">
                                        {s.titulo}
                                    </h3>
                                    <p className="mt-5 max-w-[38ch] text-[16px] text-white/85">
                                        {s.texto}
                                    </p>
                                </div>
                            ))}
                        </div>
                        <div className="mx-auto flex gap-1.5 rounded-full bg-black/20 px-3 py-2">
                            {lista.map((s, i) => (
                                <span
                                    key={s.titulo}
                                    className={`h-1 rounded-full transition-all duration-500 ${i === paso ? 'w-8 bg-white' : 'w-2 bg-white/45'}`}
                                />
                            ))}
                        </div>
                    </div>
                    <div className="puntos relative flex items-center justify-center border border-white/15">
                        <div className="relative aspect-square w-[72%] max-w-[440px] bg-white text-black shadow-[0_40px_80px_-30px_rgba(47,107,255,.45)]">
                            {lista.map((s, i) => (
                                <div
                                    key={s.titulo}
                                    aria-hidden={i !== paso}
                                    className={`absolute inset-0 flex flex-col justify-center overflow-hidden px-4 transition-all duration-500 ease-out motion-reduce:transition-none ${i === paso ? 'scale-100 opacity-100' : 'pointer-events-none scale-[0.97] opacity-0'}`}
                                >
                                    {i === paso && s.ui}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            <section
                aria-label="Lo que hace con tu extracto"
                className="space-y-3 px-5 pt-20 md:hidden"
            >
                {lista.map((s) => (
                    <article key={s.titulo} className="aparece">
                        <div className="relative bg-[#2f6bff] p-6">
                            <Cruces className="text-white/80" />
                            <h3 className="text-[28px] leading-tight font-medium tracking-[-0.03em]">
                                {s.titulo}
                            </h3>
                            <p className="mt-3 text-white/85">{s.texto}</p>
                        </div>
                        <div className="bg-white py-2 text-black">{s.ui}</div>
                    </article>
                ))}
            </section>
        </>
    );
}
