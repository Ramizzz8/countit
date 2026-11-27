<?php

namespace App\Importar;

/** Busca la fila de cabecera del extracto y reconoce qué es cada columna por su nombre. */
final class AdivinarColumnas
{
    /** Nombres de cabecera (normalizados) por dato, en orden de preferencia. */
    private const NOMBRES = [
        'fecha' => ['FECHA OPERACION', 'FECHA', 'FECHA VALOR', 'F VALOR', 'FVALOR', 'DATE'],
        'concepto' => ['CONCEPTO', 'DESCRIPCION', 'MOVIMIENTO', 'DETALLE'],
        'importe' => ['IMPORTE', 'CANTIDAD', 'AMOUNT'],
        'cargo' => ['CARGO', 'DEBE'],
        'abono' => ['ABONO', 'HABER'],
        'saldo' => ['SALDO', 'DISPONIBLE', 'BALANCE'],
    ];

    /** @param  list<list<string>>  $filas */
    public function adivinar(array $filas): Correspondencia
    {
        foreach (array_slice($filas, 0, 30, true) as $i => $fila) {
            $cols = [];
            foreach (self::NOMBRES as $dato => $nombres) {
                $cols[$dato] = $this->buscar($fila, $nombres);
            }
            if ($cols['fecha'] !== null && ($cols['concepto'] !== null || $cols['importe'] !== null || $cols['cargo'] !== null)) {
                return new Correspondencia($i, ...$cols);
            }
        }

        return new Correspondencia;
    }

    /** Huella de las cabeceras: el mismo banco da la misma firma. */
    public function firma(array $cabecera): string
    {
        return hash('sha256', implode('|', array_map(fn ($c) => self::nombre((string) $c), $cabecera)));
    }

    /** @param  list<string>  $nombres */
    private function buscar(array $fila, array $nombres): ?int
    {
        $normalizadas = array_map(fn ($c) => self::nombre((string) $c), $fila);
        foreach ($nombres as $nombre) {
            foreach ($normalizadas as $i => $c) {
                if ($c === $nombre || str_starts_with($c, $nombre.' ')) {
                    return $i;
                }
            }
        }

        return null;
    }

    private static function nombre(string $c): string
    {
        return LeerValores::normalizar($c);
    }
}
