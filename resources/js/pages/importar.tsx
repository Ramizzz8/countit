import { Head, Link, router, useForm } from '@inertiajs/react';
import { FileSpreadsheet, Upload } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { euros, fecha } from '@/lib/dinero';

type Cuenta = { id: number; nombre: string; tipo: string };
type Datos = 'fecha' | 'concepto' | 'importe' | 'cargo' | 'abono' | 'saldo';
type Correspondencia = { filaCabecera: number } & Record<Datos, number | null>;
type Vista = {
    clave: string;
    cuenta: string | null;
    archivo: string;
    cabecera: string[];
    filas: string[][];
    total: number;
    columnas: number;
    correspondencia: Correspondencia;
    recordada: boolean;
};
type Resultado = {
    cuenta: string;
    archivo: string;
    nuevos: number;
    repetidos: number;
    errores: { fila: number; motivo: string }[];
    huecos: { desde: string; hasta: string; diferencia: number }[];
};
type Ultima = {
    id: number;
    cuenta: string;
    archivo: string;
    nuevos: number;
    repetidos: number;
    errores: number;
    fecha: string;
};

const DATOS: { valor: Datos; texto: string }[] = [
    { valor: 'fecha', texto: 'Fecha' },
    { valor: 'concepto', texto: 'Concepto' },
    { valor: 'importe', texto: 'Importe' },
    { valor: 'cargo', texto: 'Cargo (gasto)' },
    { valor: 'abono', texto: 'Abono (ingreso)' },
    { valor: 'saldo', texto: 'Saldo' },
];

/** Importar un extracto: subir, revisar las columnas y confirmar. */
export default function Importar({
    cuentas,
    vista,
    resultado,
    ultimas,
    muestra,
}: {
    cuentas: Cuenta[];
    vista: Vista | null;
    resultado: Resultado | null;
    ultimas: Ultima[];
    muestra: string | null;
}) {
    return (
        <>
            <Head title="Importar" />
            <div className="mx-auto w-full max-w-5xl space-y-8 p-4 md:p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Importar un extracto
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Descarga los movimientos desde la web de tu banco en CSV
                        o Excel y súbelos aquí. El archivo se lee y se borra; no
                        lo guardamos.
                    </p>
                </div>

                {resultado && <ResumenImportacion r={resultado} />}

                {cuentas.length === 0 ? (
                    <p className="rounded-md border p-4 text-sm">
                        Primero crea la cuenta a la que pertenece el extracto.{' '}
                        <Link href="/cuentas" className="underline">
                            Crear una cuenta
                        </Link>
                    </p>
                ) : vista ? (
                    <VistaPrevia vista={vista} />
                ) : (
                    <Subir cuentas={cuentas} muestra={muestra} />
                )}

                {ultimas.length > 0 && (
                    <section className="space-y-2">
                        <h2 className="font-semibold">Últimas importaciones</h2>
                        <ul className="divide-y rounded-md border text-sm">
                            {ultimas.map((u) => (
                                <li
                                    key={u.id}
                                    className="flex flex-wrap gap-x-4 px-4 py-2"
                                >
                                    <span className="font-mono tabular-nums">
                                        {fecha(u.fecha)}
                                    </span>
                                    <span className="flex-1">
                                        {u.archivo} → {u.cuenta}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {u.nuevos} nuevos · {u.repetidos} ya
                                        estaban
                                        {u.errores > 0 &&
                                            ` · ${u.errores} sin leer`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

function Subir({
    cuentas,
    muestra,
}: {
    cuentas: Cuenta[];
    muestra: string | null;
}) {
    const form = useForm<{ cuenta_id: number; archivo: File | null }>({
        cuenta_id: cuentas[0].id,
        archivo: null,
    });
    const enviar = (e: FormEvent) => {
        e.preventDefault();
        form.post('/importar/vista-previa', { forceFormData: true });
    };

    return (
        <form
            onSubmit={enviar}
            className="grid gap-4 rounded-md border p-4 sm:grid-cols-2"
        >
            <div className="grid gap-1.5">
                <Label htmlFor="cuenta">Cuenta</Label>
                <select
                    id="cuenta"
                    value={form.data.cuenta_id}
                    onChange={(e) =>
                        form.setData('cuenta_id', Number(e.target.value))
                    }
                    className="h-9 rounded-md border bg-transparent px-3 text-sm"
                >
                    {cuentas.map((c) => (
                        <option key={c.id} value={c.id}>
                            {c.nombre}
                        </option>
                    ))}
                </select>
                <InputError message={form.errors.cuenta_id} />
            </div>
            <div className="grid gap-1.5">
                <Label htmlFor="archivo">
                    Extracto (CSV o Excel, hasta 5 MB)
                </Label>
                <label className="flex h-9 cursor-pointer items-center gap-3 rounded-md border px-1 text-sm focus-within:ring-2 focus-within:ring-ring">
                    <span className="rounded bg-secondary px-3 py-1 font-medium">
                        Elegir archivo
                    </span>
                    <span className="min-w-0 truncate text-muted-foreground">
                        {form.data.archivo?.name ?? 'Ningún archivo elegido'}
                    </span>
                    <input
                        id="archivo"
                        type="file"
                        accept=".csv,.txt,.xlsx"
                        onChange={(e) =>
                            form.setData('archivo', e.target.files?.[0] ?? null)
                        }
                        className="sr-only"
                    />
                </label>
                <InputError message={form.errors.archivo} />
            </div>
            <div className="flex flex-wrap items-center gap-4 sm:col-span-2">
                <Button
                    type="submit"
                    disabled={form.processing || !form.data.archivo}
                >
                    <Upload className="size-4" />
                    Ver vista previa
                </Button>
                {muestra && (
                    <a
                        href={muestra}
                        className="inline-flex items-center gap-1.5 text-sm underline"
                    >
                        <FileSpreadsheet className="size-4" />
                        Descargar un extracto de muestra para probar
                    </a>
                )}
            </div>
        </form>
    );
}

function VistaPrevia({ vista }: { vista: Vista }) {
    const [m, setM] = useState<Correspondencia>(vista.correspondencia);
    const [enviando, setEnviando] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const columnas = Array.from({ length: vista.columnas }, (_, i) => i);
    const datoDe = (i: number) =>
        DATOS.find((d) => m[d.valor] === i)?.valor ?? '';

    const elegir = (col: number, dato: Datos | '') => {
        const nueva = { ...m };
        DATOS.forEach((d) => {
            if (nueva[d.valor] === col) nueva[d.valor] = null;
        });
        if (dato) nueva[dato] = col;
        if (dato === 'importe') nueva.cargo = nueva.abono = null;
        if (dato === 'cargo' || dato === 'abono') nueva.importe = null;
        setM(nueva);
    };

    const confirmar = () => {
        setEnviando(true);
        router.post(
            '/importar/confirmar',
            { clave: vista.clave, columnas: m },
            {
                onError: (e) =>
                    setError(
                        e.columnas ?? e.clave ?? 'No se ha podido importar.',
                    ),
                onFinish: () => setEnviando(false),
            },
        );
    };

    return (
        <section className="space-y-4">
            <div className="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 className="font-semibold">
                        {vista.archivo} → {vista.cuenta}
                    </h2>
                    <p className="text-sm text-muted-foreground">
                        {vista.total} filas.{' '}
                        {vista.recordada
                            ? 'Usamos las columnas que confirmaste la última vez con este banco.'
                            : 'Hemos adivinado qué es cada columna: revísalo antes de confirmar.'}
                    </p>
                </div>
                <div className="flex gap-2">
                    <Button
                        variant="outline"
                        onClick={() => router.post('/importar/cancelar')}
                    >
                        Cancelar
                    </Button>
                    <Button onClick={confirmar} disabled={enviando}>
                        Importar {vista.total} filas
                    </Button>
                </div>
            </div>
            {error && <p className="text-sm text-destructive">{error}</p>}
            <div className="overflow-x-auto rounded-md border">
                <table className="w-full text-sm">
                    <thead>
                        <tr className="border-b bg-muted/40">
                            {columnas.map((i) => (
                                <th
                                    key={i}
                                    className="p-2 text-left font-normal"
                                >
                                    <select
                                        aria-label={`Qué es la columna ${vista.cabecera[i] ?? i + 1}`}
                                        value={datoDe(i)}
                                        onChange={(e) =>
                                            elegir(
                                                i,
                                                e.target.value as Datos | '',
                                            )
                                        }
                                        className="h-8 w-full min-w-28 rounded-md border bg-background px-2 text-xs"
                                    >
                                        <option value="">No usar</option>
                                        {DATOS.map((d) => (
                                            <option
                                                key={d.valor}
                                                value={d.valor}
                                            >
                                                {d.texto}
                                            </option>
                                        ))}
                                    </select>
                                    <span className="mt-1 block truncate text-xs text-muted-foreground">
                                        {vista.cabecera[i] ?? ''}
                                    </span>
                                </th>
                            ))}
                        </tr>
                    </thead>
                    <tbody>
                        {vista.filas.map((f, n) => (
                            <tr key={n} className="border-b last:border-0">
                                {columnas.map((i) => (
                                    <td
                                        key={i}
                                        className={`max-w-64 truncate p-2 ${datoDe(i) ? '' : 'text-muted-foreground/60'}`}
                                    >
                                        {f[i] ?? ''}
                                    </td>
                                ))}
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            {vista.total > vista.filas.length && (
                <p className="text-xs text-muted-foreground">
                    Se muestran las {vista.filas.length} primeras filas.
                </p>
            )}
        </section>
    );
}

function ResumenImportacion({ r }: { r: Resultado }) {
    return (
        <section className="space-y-2 rounded-md border p-4">
            <h2 className="font-semibold">
                {r.archivo} → {r.cuenta}
            </h2>
            <p className="text-sm">
                <strong className="font-mono tabular-nums">{r.nuevos}</strong>{' '}
                movimientos nuevos,{' '}
                <strong className="font-mono tabular-nums">
                    {r.repetidos}
                </strong>{' '}
                ya estaban
                {r.errores.length > 0 && (
                    <>
                        ,{' '}
                        <strong className="font-mono tabular-nums">
                            {r.errores.length}
                        </strong>{' '}
                        filas no se pudieron leer
                    </>
                )}
                .
            </p>
            {r.errores.length > 0 && (
                <ul className="list-inside list-disc text-sm text-muted-foreground">
                    {r.errores.slice(0, 20).map((e) => (
                        <li key={e.fila}>
                            Fila {e.fila}: {e.motivo}
                        </li>
                    ))}
                </ul>
            )}
            {r.huecos.length > 0 && (
                <div className="text-sm">
                    <p className="font-medium">
                        El saldo del banco no cuadra en estos tramos: faltan
                        movimientos.
                    </p>
                    <ul className="list-inside list-disc text-muted-foreground">
                        {r.huecos.map((h) => (
                            <li key={`${h.desde}-${h.hasta}`}>
                                Entre el {fecha(h.desde)} y el {fecha(h.hasta)}{' '}
                                (diferencia {euros(h.diferencia)})
                            </li>
                        ))}
                    </ul>
                </div>
            )}
            <Link href="/movimientos" className="text-sm underline">
                Ver los movimientos
            </Link>
        </section>
    );
}
