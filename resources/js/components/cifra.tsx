import { useEffect, useRef, useState } from 'react';
import { euros } from '@/lib/dinero';
import { cn } from '@/lib/utils';

/** Cuenta de 0 a `objetivo` en ~0,7 s la primera vez que se pinta; luego salta sin animar. */
function useContar(objetivo: number, animar: boolean) {
    const [valor, setValor] = useState(animar ? 0 : objetivo);
    const hecho = useRef(!animar);

    useEffect(() => {
        if (
            hecho.current ||
            window.matchMedia('(prefers-reduced-motion: reduce)').matches
        ) {
            hecho.current = true;
            setValor(objetivo);

            return;
        }
        hecho.current = true;
        const inicio = performance.now();
        let id = 0;
        const paso = (t: number) => {
            const k = Math.min(1, (t - inicio) / 700);
            setValor(Math.round(objetivo * (1 - Math.pow(1 - k, 3))));
            if (k < 1) {
                id = requestAnimationFrame(paso);
            }
        };
        id = requestAnimationFrame(paso);

        return () => cancelAnimationFrame(id);
    }, [objetivo]);

    return valor;
}

/**
 * Un importe en monoespaciada con dígitos tabulares. El signo va en el texto;
 * el color (verde/rojo) solo cuando `polaridad` lo pide, para lo que «se movió».
 * Con `animar`, la cifra cuenta desde cero al aparecer (solo las cifras grandes del panel).
 */
export function Cifra({
    centimos,
    signo = false,
    polaridad = false,
    animar = false,
    className,
}: {
    centimos: number;
    signo?: boolean;
    polaridad?: boolean;
    animar?: boolean;
    className?: string;
}) {
    const mostrado = useContar(centimos, animar);
    const texto = euros(mostrado);
    const conSigno = signo && centimos > 0 ? `+${texto}` : texto;

    return (
        <span
            className={cn(
                'cifra whitespace-nowrap',
                polaridad && centimos > 0 && 'text-positive',
                polaridad && centimos < 0 && 'text-negative',
                className,
            )}
            aria-label={animar ? euros(centimos) : undefined}
        >
            {conSigno}
        </span>
    );
}
