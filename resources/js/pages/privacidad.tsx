import { Head, Link } from '@inertiajs/react';

/** Qué guarda Countit y qué no. Página pública. */
export default function Privacidad() {
    return (
        <>
            <Head title="Privacidad" />
            <main className="mx-auto max-w-2xl space-y-6 px-5 py-14 text-[15px] leading-relaxed">
                <Link
                    href="/"
                    className="text-sm text-muted-foreground underline"
                >
                    ← Countit
                </Link>
                <h1 className="text-3xl font-semibold tracking-tight">
                    Privacidad
                </h1>
                <p>
                    Countit es una web personal de demostración. Estas son las
                    reglas con las que trata tus datos.
                </p>
                <h2 className="pt-2 text-lg font-semibold">
                    No nos conectamos con tu banco
                </h2>
                <p>
                    Nunca te pedimos usuario, contraseña ni acceso a tu banca.
                    Eres tú quien descarga el extracto y lo sube.
                </p>
                <h2 className="pt-2 text-lg font-semibold">
                    El archivo se borra al leerlo
                </h2>
                <p>
                    Del extracto guardamos solo los movimientos: fecha,
                    concepto, importe y saldo. El archivo no se guarda. Las
                    filas esperan cifradas como mucho 30 minutos a que confirmes
                    la importación.
                </p>
                <h2 className="pt-2 text-lg font-semibold">
                    Ni IBAN ni números de tarjeta
                </h2>
                <p>
                    De cada cuenta guardamos un nombre y, si quieres, los 4
                    últimos dígitos. Al leer los conceptos quitamos los números
                    largos (tarjetas y referencias).
                </p>
                <h2 className="pt-2 text-lg font-semibold">Datos públicos</h2>
                <p>
                    Los índices de precios vienen del INE y los tipos de cambio
                    y el Euríbor, del Banco Central Europeo. Para eso no se
                    envía ningún dato tuyo: Countit los descarga una vez al día.
                </p>
                <h2 className="pt-2 text-lg font-semibold">Borrarlo todo</h2>
                <p>
                    En Ajustes → Perfil puedes borrar tu cuenta: se borran a la
                    vez tus cuentas, movimientos, reglas e inversiones. Las
                    cuentas de ejemplo se borran solas a las 24 horas.
                </p>
                <h2 className="pt-2 text-lg font-semibold">Contacto</h2>
                <p>
                    Para cualquier duda:{' '}
                    <a className="underline" href="mailto:hola@andresrami.com">
                        hola@andresrami.com
                    </a>
                    .
                </p>
            </main>
        </>
    );
}
