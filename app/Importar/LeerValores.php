<?php

namespace App\Importar;

use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** Convierte el texto de un extracto bancario en importes (céntimos), fechas y conceptos comparables. */
final class LeerValores
{
    /** «1.234,56», «1.234,56-», «(45,00)», «-1234.56», «1,234.56» → céntimos con signo. */
    public static function importe(string $texto): ?int
    {
        $t = trim(str_ireplace(['€', 'eur'], '', $texto));
        $t = preg_replace('/\s+/u', '', $t);
        if ($t === '') {
            return null;
        }

        $negativo = false;
        if (preg_match('/^\((.*)\)$/', $t, $m)) {
            [$t, $negativo] = [$m[1], true];
        }
        if (str_starts_with($t, '-') || str_ends_with($t, '-')) {
            [$t, $negativo] = [trim($t, '-'), true];
        }
        $t = ltrim($t, '+');
        if (! preg_match('/^\d[\d.,]*$/', $t)) {
            return null;
        }

        // El último separador seguido de 1 o 2 cifras al final es el decimal; los demás son de miles.
        $decimales = '';
        if (preg_match('/[.,](\d{1,2})$/', $t, $m)) {
            $decimales = $m[1];
            $t = substr($t, 0, -strlen($m[0]));
        }
        $enteros = str_replace(['.', ','], '', $t);
        // Más de 13 cifras no es dinero, es una referencia (y desbordaría el entero).
        if (strlen(ltrim($enteros, '0')) > 13) {
            return null;
        }
        $centimos = (int) $enteros * 100 + (int) str_pad($decimales, 2, '0');

        return $negativo ? -$centimos : $centimos;
    }

    /** «05/03/2026», «05-03-26», «2026-03-05» o número de serie de Excel → fecha. */
    public static function fecha(string|float|int $valor): ?CarbonImmutable
    {
        if (is_string($valor)) {
            $valor = trim($valor);
            if (preg_match('/^\d{5}(\.\d+)?$/', $valor)) {
                $valor = (float) $valor;
            }
        }
        if (is_float($valor) || is_int($valor)) {
            $dias = (int) floor($valor);

            return $dias > 20000 && $dias < 80000 ? CarbonImmutable::create(1899, 12, 30)->addDays($dias) : null;
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $valor, $m)) {
            [$a, $mes, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('#^(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{2}|\d{4})$#', $valor, $m)) {
            [$d, $mes, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            $a = $a < 100 ? 2000 + $a : $a;
        } else {
            return null;
        }

        return checkdate($mes, $d, $a) ? CarbonImmutable::create($a, $mes, $d) : null;
    }

    /** Mayúsculas, sin tildes ni puntuación, sin números de tarjeta ni referencias largas. */
    public static function normalizar(string $concepto): string
    {
        $t = mb_strtoupper(Str::ascii($concepto));
        $t = preg_replace('/[\d*]*\*[\d*]*|\d{6,}/', ' ', $t);
        $t = preg_replace('/[.,:;\'"`]/', '', $t);
        $t = preg_replace('/[^A-Z0-9& ]+/', ' ', $t);

        return trim(preg_replace('/\s+/', ' ', $t));
    }
}
