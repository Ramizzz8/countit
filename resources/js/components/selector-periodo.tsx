import { router } from '@inertiajs/react';
import { cn } from '@/lib/utils';

export type Periodo = { desde: string; hasta: string; tipo: string };

const OPCIONES = [
    { tipo: 'anterior', texto: 'Mes pasado' },
    { tipo: 'mes', texto: 'Este mes' },
    { tipo: 'trimestre', texto: '3 meses' },
    { tipo: 'ano', texto: '12 meses' },
];

/** Selector de periodo común. La opción elegida se marca con una línea de 1 px bajo su etiqueta. */
export function SelectorPeriodo({ periodo }: { periodo: Periodo }) {
    const ir = (params: Record<string, string>) =>
        router.get(window.location.pathname, params, {
            preserveScroll: true,
            preserveState: true,
        });

    return (
        <div className="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
            {OPCIONES.map((o) => (
                <button
                    key={o.tipo}
                    type="button"
                    onClick={() => ir({ periodo: o.tipo })}
                    aria-pressed={periodo.tipo === o.tipo}
                    className={cn(
                        'pb-1 text-muted-foreground transition-colors hover:text-foreground',
                        periodo.tipo === o.tipo &&
                            'text-foreground shadow-[inset_0_-2px_0_var(--linea)]',
                    )}
                >
                    {o.texto}
                </button>
            ))}
            <span className="flex items-center gap-1.5 text-muted-foreground">
                <input
                    type="date"
                    aria-label="Desde"
                    defaultValue={periodo.desde}
                    onChange={(e) =>
                        e.target.value &&
                        ir({
                            periodo: 'personalizado',
                            desde: e.target.value,
                            hasta: periodo.hasta,
                        })
                    }
                    className={cn(
                        'cifra h-8 rounded-md border bg-transparent px-2 text-xs',
                        periodo.tipo === 'personalizado' &&
                            'border-[var(--linea)]',
                    )}
                />
                –
                <input
                    type="date"
                    aria-label="Hasta"
                    defaultValue={periodo.hasta}
                    onChange={(e) =>
                        e.target.value &&
                        ir({
                            periodo: 'personalizado',
                            desde: periodo.desde,
                            hasta: e.target.value,
                        })
                    }
                    className={cn(
                        'cifra h-8 rounded-md border bg-transparent px-2 text-xs',
                        periodo.tipo === 'personalizado' &&
                            'border-[var(--linea)]',
                    )}
                />
            </span>
        </div>
    );
}
