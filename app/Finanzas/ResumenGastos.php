<?php

namespace App\Finanzas;

use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

/** El gasto de consumo visto por categoría, por día y por mes. Siempre en positivo (lo gastado). */
class ResumenGastos
{
    private const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    /** @return list<array{categoria: string, etiqueta: string, total: int}> */
    public function porCategoria(User $u, Periodo $p): array
    {
        return $this->consumo($u)
            ->whereBetween('fecha', [$p->desde->toDateString(), $p->hasta->toDateString()])
            ->selectRaw('categoria, -SUM(importe_centimos) as total')->groupBy('categoria')
            ->orderByDesc('total')->get()
            ->filter(fn ($r) => $r->total > 0)
            ->map(fn ($r) => ['categoria' => $r->categoria->value, 'etiqueta' => $r->categoria->etiqueta(), 'total' => (int) $r->total])
            ->values()->all();
    }

    /** @return list<array{0: string, 1: int}> fecha y gasto del día */
    public function porDia(User $u, int $ano): array
    {
        return $this->consumo($u)
            ->whereBetween('fecha', ["{$ano}-01-01", "{$ano}-12-31"])
            ->selectRaw('fecha as dia, -SUM(importe_centimos) as total')->groupBy('fecha')->orderBy('fecha')
            ->toBase()->get()
            ->filter(fn ($r) => $r->total > 0)
            ->map(fn ($r) => [substr((string) $r->dia, 0, 10), (int) $r->total])
            ->values()->all();
    }

    /**
     * Gasto de cada mes por categoría: las 6 categorías con más gasto en la ventana y el resto en «Otros».
     *
     * @return array{meses: list<string>, series: list<array{etiqueta: string, datos: list<int>}>}
     */
    public function porMes(User $u, CarbonImmutable $hasta, int $meses = 12): array
    {
        $inicio = $hasta->startOfMonth()->subMonthsNoOverflow($meses - 1);
        $claves = [];
        $etiquetas = [];
        for ($m = $inicio; $m->lte($hasta); $m = $m->addMonthNoOverflow()) {
            $claves[] = $m->format('Y-m');
            $etiquetas[] = self::MESES[$m->month - 1].' '.$m->format('y');
        }

        $filas = $this->consumo($u)
            ->whereBetween('fecha', [$inicio->toDateString(), $hasta->endOfMonth()->toDateString()])
            ->selectRaw("categoria, strftime('%Y-%m', fecha) as mes, -SUM(importe_centimos) as total")
            ->groupBy('categoria', 'mes')->get();

        $totales = [];
        $porCat = [];
        foreach ($filas as $f) {
            $c = $f->categoria->etiqueta();
            $totales[$c] = ($totales[$c] ?? 0) + (int) $f->total;
            $porCat[$c][$f->mes] = (int) $f->total;
        }
        arsort($totales);
        $principales = array_slice(array_keys(array_filter($totales, fn ($t) => $t > 0)), 0, 6);

        $series = [];
        foreach ($principales as $c) {
            $series[] = ['etiqueta' => $c, 'datos' => array_map(fn ($k) => max(0, $porCat[$c][$k] ?? 0), $claves)];
        }
        $resto = array_diff(array_keys($porCat), $principales);
        if ($resto !== []) {
            $series[] = ['etiqueta' => 'Otros', 'datos' => array_map(
                fn ($k) => max(0, array_sum(array_map(fn ($c) => $porCat[$c][$k] ?? 0, $resto))),
                $claves,
            )];
        }

        return ['meses' => $etiquetas, 'series' => $series];
    }

    private function consumo(User $u): Builder
    {
        return Movimiento::query()
            ->whereIn('cuenta_id', $u->cuentas()->select('id'))
            ->whereIn('categoria', array_map(fn (Categoria $c) => $c->value, Categoria::consumo()));
    }
}
