import { Link, usePage } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect, useState } from 'react';

const TAREAS = [
    {
        texto: 'Mira a dónde fue el dinero de Marta este año en el flujo del resumen.',
        href: '/resumen?periodo=ano',
    },
    {
        texto: 'Corrige la categoría de un movimiento y deja que Countit cree la regla.',
        href: '/movimientos?categoria=sin_categoria',
    },
    {
        texto: 'Importa el extracto de muestra: verás que no duplica nada.',
        href: '/importar',
    },
];

const CLAVE = 'countit-guia-cerrada';

/** Primeros pasos de la cuenta de ejemplo. Solo para las copias temporales; se puede cerrar. */
export function GuiaDemo() {
    const { demo } = usePage().props as { demo?: { caduca_en: string } | null };
    const [cerrada, setCerrada] = useState(true);
    useEffect(() => setCerrada(localStorage.getItem(CLAVE) === '1'), []);

    if (!demo || cerrada) {
        return null;
    }

    return (
        <aside
            aria-label="Primeros pasos de la cuenta de ejemplo"
            className="mx-4 mt-4 rounded-md bg-card p-4 shadow-[inset_1px_0_0_var(--linea)] md:mx-6"
        >
            <div className="flex items-start justify-between gap-4">
                <div>
                    <p className="font-semibold">
                        Estás en la cuenta de ejemplo de Marta
                    </p>
                    <p className="text-sm text-muted-foreground">
                        Un año de movimientos inventados. Es tu copia: cambia lo
                        que quieras, se borra sola en 24 horas.
                    </p>
                </div>
                <button
                    type="button"
                    aria-label="Cerrar la guía"
                    className="rounded p-1 hover:bg-muted"
                    onClick={() => {
                        localStorage.setItem(CLAVE, '1');
                        setCerrada(true);
                    }}
                >
                    <X className="size-4" />
                </button>
            </div>
            <ol className="mt-3 grid gap-2 sm:grid-cols-3">
                {TAREAS.map((t, i) => (
                    <li key={t.href}>
                        <Link
                            href={t.href}
                            className="flex h-full gap-3 rounded-md bg-muted/50 p-3 text-sm transition hover:bg-muted"
                        >
                            <span className="cifra text-muted-foreground">
                                {i + 1}
                            </span>
                            {t.texto}
                        </Link>
                    </li>
                ))}
            </ol>
        </aside>
    );
}
