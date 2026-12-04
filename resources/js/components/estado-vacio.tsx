import { Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';

/** Lo que se ve cuando aún no hay datos: qué falta y cómo conseguirlo. */
export function EstadoVacio({
    titulo,
    texto,
    accion = { texto: 'Importar un extracto', href: '/importar' },
}: {
    titulo: string;
    texto: string;
    accion?: { texto: string; href: string } | null;
}) {
    return (
        <div className="entra mx-auto flex max-w-md flex-col items-start gap-3 py-16">
            <h2 className="text-xl font-semibold">{titulo}</h2>
            <p className="text-sm text-muted-foreground">{texto}</p>
            {accion && (
                <Button asChild>
                    <Link href={accion.href}>{accion.texto}</Link>
                </Button>
            )}
        </div>
    );
}

/** Tarjeta del panel: más oscura que el fondo, con su título y su pie de periodo. */
export function Tarjeta({
    titulo,
    nota,
    className = '',
    children,
}: {
    titulo: string;
    nota?: string;
    className?: string;
    children: React.ReactNode;
}) {
    return (
        <section
            className={`tarjeta min-w-0 rounded-lg bg-card p-4 sm:p-5 ${className}`}
        >
            <header className="mb-4 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                <h2 className="text-base font-semibold">{titulo}</h2>
                {nota && (
                    <span className="text-xs text-muted-foreground">
                        {nota}
                    </span>
                )}
            </header>
            {children}
        </section>
    );
}
