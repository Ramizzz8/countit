<?php

namespace App\Finanzas;

/** El dinero se guarda en céntimos enteros; aquí se pasa a texto en español. */
final class Dinero
{
    public static function texto(int $centimos): string
    {
        $signo = $centimos < 0 ? '-' : '';

        return $signo.number_format(abs($centimos) / 100, 2, ',', '.').' €';
    }
}
