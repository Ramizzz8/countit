const formato = new Intl.NumberFormat('es-ES', {
    style: 'currency',
    currency: 'EUR',
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
    useGrouping: 'always',
});

/** Céntimos → «1.234,56 €». */
export function euros(centimos: number): string {
    return formato.format(centimos / 100);
}

const fechaCorta = new Intl.DateTimeFormat('es-ES', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
});

/** «2026-03-05» → «05/03/2026». */
export function fecha(iso: string): string {
    return fechaCorta.format(new Date(`${iso.slice(0, 10)}T12:00:00`));
}

/** En una frase, que «780,00 €» no se parta entre dos líneas. */
export function sinPartir(texto: string): string {
    return texto.replace(/ €/g, '\u00a0€');
}
