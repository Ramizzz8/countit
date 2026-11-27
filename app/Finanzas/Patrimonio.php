<?php

namespace App\Finanzas;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Patrimonio neto = saldos de las cuentas + valor de las inversiones − deudas (tarjetas con saldo negativo
 * y, cuando exista, el capital pendiente de la hipoteca).
 */
class Patrimonio
{
    /** @return list<array{fecha: string, cuentas: int, inversiones: int, deudas: int, neto: int}> */
    public function serie(User $u, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $cuentas = $u->cuentas()->get(['id', 'tipo', 'saldo_inicial_centimos']);
        if ($cuentas->isEmpty()) {
            return [];
        }

        // Saldo de cada cuenta al empezar el periodo y lo que cambia cada día dentro de él.
        $saldo = [];
        foreach ($cuentas as $c) {
            $saldo[$c->id] = $c->saldo_inicial_centimos;
        }
        $antes = DB::table('movimientos')->whereIn('cuenta_id', $cuentas->pluck('id'))->where('fecha', '<', $desde->toDateString())
            ->groupBy('cuenta_id')->selectRaw('cuenta_id, SUM(importe_centimos) as total')->pluck('total', 'cuenta_id');
        foreach ($antes as $id => $total) {
            $saldo[$id] += (int) $total;
        }
        $cambios = DB::table('movimientos')->whereIn('cuenta_id', $cuentas->pluck('id'))
            ->whereBetween('fecha', [$desde->toDateString(), $hasta->toDateString()])
            ->groupBy('cuenta_id', 'fecha')->selectRaw('cuenta_id, fecha, SUM(importe_centimos) as total')->get()
            ->groupBy(fn ($r) => substr((string) $r->fecha, 0, 10));
        $tarjeta = $cuentas->where('tipo', 'tarjeta')->pluck('id')->flip();

        $serie = [];
        for ($d = $desde; $d->lte($hasta); $d = $d->addDay()) {
            $dia = $d->toDateString();
            foreach ($cambios[$dia] ?? [] as $r) {
                $saldo[$r->cuenta_id] += (int) $r->total;
            }
            $enCuentas = 0;
            $deudas = 0;
            foreach ($saldo as $id => $s) {
                if (isset($tarjeta[$id]) && $s < 0) {
                    $deudas -= $s;
                } else {
                    $enCuentas += $s;
                }
            }
            $inversiones = $this->inversiones($u, $d);
            $serie[] = ['fecha' => $dia, 'cuentas' => $enCuentas, 'inversiones' => $inversiones, 'deudas' => $deudas, 'neto' => $enCuentas + $inversiones - $deudas];
        }

        return $serie;
    }

    public function actual(User $u): int
    {
        $hoy = CarbonImmutable::today();
        $serie = $this->serie($u, $hoy, $hoy);

        return $serie[0]['neto'] ?? 0;
    }

    /** Valor de las inversiones ese día (se rellena cuando existe la valoración de inversiones). */
    protected function inversiones(User $u, CarbonImmutable $dia): int
    {
        return 0;
    }
}
