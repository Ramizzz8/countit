import { cn } from '@/lib/utils';
import { euros } from '@/lib/dinero';

/**
 * Un importe en monoespaciada con dígitos tabulares. El signo va en el texto;
 * el color (verde/rojo) solo cuando `polaridad` lo pide, para lo que «se movió».
 */
export function Cifra({
    centimos,
    signo = false,
    polaridad = false,
    className,
}: {
    centimos: number;
    signo?: boolean;
    polaridad?: boolean;
    className?: string;
}) {
    const texto = euros(centimos);
    const conSigno = signo && centimos > 0 ? `+${texto}` : texto;

    return (
        <span
            className={cn(
                'cifra whitespace-nowrap',
                polaridad && centimos > 0 && 'text-positive',
                polaridad && centimos < 0 && 'text-negative',
                className,
            )}
        >
            {conSigno}
        </span>
    );
}
