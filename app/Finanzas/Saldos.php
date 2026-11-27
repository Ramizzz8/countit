<?php

namespace App\Finanzas;

use App\Models\Cuenta;
use App\Models\Movimiento;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Saldo de una cuenta = saldo inicial + suma de sus movimientos.
 * Si el extracto trae saldo, manda el del banco: el saldo inicial se recalcula para que cuadre.
 */
class Saldos
{
    public function actual(Cuenta $c): int
    {
        return $c->saldo_inicial_centimos + (int) $c->movimientos()->sum('importe_centimos');
    }

    public function alDia(Cuenta $c, CarbonImmutable $dia): int
    {
        return $c->saldo_inicial_centimos + (int) $c->movimientos()->whereDate('fecha', '<=', $dia->toDateString())->sum('importe_centimos');
    }

    /** El movimiento más reciente con saldo fija el saldo inicial. */
    public function recalibrar(Cuenta $c): void
    {
        $acumulado = 0;
        $inicial = null;
        foreach ($this->cronologicos($c) as $m) {
            $acumulado += $m->importe_centimos;
            if ($m->saldo_centimos !== null) {
                $inicial = $m->saldo_centimos - $acumulado;
            }
        }
        if ($inicial !== null) {
            $c->update(['saldo_inicial_centimos' => $inicial]);
        }
    }

    /**
     * Tramos donde el saldo del banco no cuadra con los movimientos: faltan movimientos entre dos fechas.
     *
     * @return list<array{desde: string, hasta: string, diferencia: int}>
     */
    public function huecos(Cuenta $c): array
    {
        $huecos = [];
        $esperado = null;
        $desde = null;
        foreach ($this->cronologicos($c) as $m) {
            if ($esperado !== null) {
                $esperado += $m->importe_centimos;
            }
            if ($m->saldo_centimos === null) {
                continue;
            }
            if ($esperado !== null && $esperado !== $m->saldo_centimos) {
                $huecos[] = ['desde' => $desde, 'hasta' => $m->fecha->toDateString(), 'diferencia' => $m->saldo_centimos - $esperado];
            }
            $esperado = $m->saldo_centimos;
            $desde = $m->fecha->toDateString();
        }

        return $huecos;
    }

    /** @return Collection<int, Movimiento> */
    private function cronologicos(Cuenta $c): Collection
    {
        return $c->movimientos()->orderBy('fecha')->orderBy('importacion_id')->orderBy('orden')->orderBy('id')
            ->get(['id', 'fecha', 'importe_centimos', 'saldo_centimos']);
    }
}
