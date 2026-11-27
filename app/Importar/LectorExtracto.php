<?php

namespace App\Importar;

use DateTimeInterface;
use InvalidArgumentException;
use OpenSpout\Reader\XLSX\Options;
use OpenSpout\Reader\XLSX\Reader;
use Throwable;

/** Lee un extracto CSV o XLSX como filas de texto. No interpreta nada: eso lo hacen AdivinarColumnas y LeerValores. */
class LectorExtracto
{
    public const MAX_FILAS = 20_000;

    /** @return list<list<string>> */
    public function leer(string $ruta, string $extension): array
    {
        return match (strtolower($extension)) {
            'csv', 'txt' => $this->csv($ruta),
            'xlsx' => $this->xlsx($ruta),
            default => throw new InvalidArgumentException('Sube el extracto en CSV o Excel (.xlsx).'),
        };
    }

    /** @return list<list<string>> */
    private function csv(string $ruta): array
    {
        $texto = @file_get_contents($ruta);
        if ($texto === false) {
            throw new InvalidArgumentException('No hemos podido leer el archivo.');
        }
        $texto = preg_replace('/^\xEF\xBB\xBF/', '', $texto);
        if (! mb_check_encoding($texto, 'UTF-8')) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
        }

        $separador = $this->separador($texto);
        $flujo = fopen('php://temp', 'r+');
        fwrite($flujo, $texto);
        rewind($flujo);

        $filas = [];
        while (($fila = fgetcsv($flujo, null, $separador, '"', '')) !== false) {
            $filas[] = array_map(fn ($c) => trim((string) $c), $fila);
            $this->comprobarTamano($filas);
        }
        fclose($flujo);

        return $filas;
    }

    /** @return list<list<string>> */
    private function xlsx(string $ruta): array
    {
        // Se conservan las filas vacías para que los números de fila coincidan con los del Excel.
        $lector = new Reader(new Options(SHOULD_PRESERVE_EMPTY_ROWS: true));
        try {
            $lector->open($ruta);
            $filas = [];
            foreach ($lector->getSheetIterator() as $hoja) {
                foreach ($hoja->getRowIterator() as $fila) {
                    $filas[] = array_map(fn ($v) => $this->celda($v), $fila->toArray());
                    $this->comprobarTamano($filas);
                }
                break; // Solo la primera hoja.
            }
        } catch (InvalidArgumentException $e) {
            throw $e;
        } catch (Throwable) {
            throw new InvalidArgumentException('No hemos podido leer el archivo de Excel.');
        } finally {
            $lector->close();
        }

        return $filas;
    }

    private function celda(mixed $v): string
    {
        return match (true) {
            $v instanceof DateTimeInterface => $v->format('Y-m-d'),
            is_float($v) => number_format($v, 2, '.', ''),
            $v === null => '',
            default => trim((string) $v),
        };
    }

    /** El separador con más apariciones constantes en las primeras líneas con contenido. */
    private function separador(string $texto): string
    {
        $lineas = array_slice(array_filter(preg_split('/\r\n|\r|\n/', $texto), fn ($l) => trim($l) !== ''), 0, 15);
        $mejor = ';';
        $max = 0;
        foreach ([';', ',', "\t"] as $s) {
            $cuenta = array_sum(array_map(fn ($l) => substr_count($l, $s), $lineas));
            if ($cuenta > $max) {
                [$mejor, $max] = [$s, $cuenta];
            }
        }

        return $mejor;
    }

    private function comprobarTamano(array $filas): void
    {
        if (count($filas) > self::MAX_FILAS) {
            throw new InvalidArgumentException('El archivo tiene demasiadas filas: como mucho 20.000 movimientos por archivo.');
        }
    }
}
