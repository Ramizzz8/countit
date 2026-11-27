<?php

namespace App\Finanzas;

use App\Models\IndiceIpc;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * «Tu inflación real»: la variación anual de cada grupo del IPC del INE, ponderada por lo que tú gastas
 * en él (tus últimos 12 meses), frente al IPC general. Es una estimación con índices oficiales, no tus precios.
 */
class InflacionPersonal
{
    public const MESES_MINIMOS = 3;

    /**
     * @return array{mes: string, tuya: float, oficial: ?float, aportes: list<array{categoria: string, peso: float, variacion: float, aporte: float}>,
     *               serie: list<array{mes: string, tuya: float, oficial: ?float}>, fuente: string}|null
     */
    public function para(User $u, ?CarbonImmutable $mes = null): ?array
    {
        $mes ??= $this->ultimoMesConGrupos();
        if ($mes === null || $this->mesesConGasto($u, $mes) < self::MESES_MINIMOS) {
            return null;
        }

        $pesos = $this->pesos($u, $mes);
        if ($pesos === []) {
            return null;
        }
        [$tuya, $aportes] = $this->calcular($pesos, $this->variaciones($mes));

        $serie = [];
        for ($m = $mes->subMonthsNoOverflow(11); $m->lte($mes); $m = $m->addMonthNoOverflow()) {
            $variaciones = $this->variaciones($m);
            if (count($variaciones) > 1) {
                $serie[] = ['mes' => $m->format('Y-m'), 'tuya' => $this->calcular($pesos, $variaciones)[0], 'oficial' => $variaciones['general'] ?? null];
            }
        }

        return [
            'mes' => $mes->format('Y-m'),
            'tuya' => $tuya,
            'oficial' => $this->variaciones($mes)['general'] ?? null,
            'aportes' => $aportes,
            'serie' => $serie,
            'fuente' => 'INE',
        ];
    }

    public function mesesConGasto(User $u, ?CarbonImmutable $mes = null): int
    {
        $mes ??= $this->ultimoMesConGrupos() ?? CarbonImmutable::today()->startOfMonth();

        return $this->consumo($u, $mes)->selectRaw("strftime('%Y-%m', fecha) as m")->distinct()->pluck('m')->count();
    }

    public function ultimoMesConGrupos(): ?CarbonImmutable
    {
        $periodo = IndiceIpc::where('grupo', '!=', 'general')->whereNotNull('variacion_anual')->max('periodo');

        return $periodo ? CarbonImmutable::parse($periodo)->startOfMonth() : null;
    }

    /** @return array<string, float> peso (0–1) de cada categoría de consumo en los 12 meses hasta $mes */
    private function pesos(User $u, CarbonImmutable $mes): array
    {
        $totales = $this->consumo($u, $mes)->selectRaw('categoria, -SUM(importe_centimos) as total')->groupBy('categoria')
            ->pluck('total', 'categoria')->map(fn ($v) => max(0, (int) $v))->filter();
        $suma = $totales->sum();

        return $suma > 0 ? $totales->map(fn ($v) => $v / $suma)->all() : [];
    }

    /** @return array<string, float> variación anual por grupo (y «general») en ese mes */
    private function variaciones(CarbonImmutable $mes): array
    {
        return IndiceIpc::where('periodo', $mes->toDateString())->whereNotNull('variacion_anual')
            ->pluck('variacion_anual', 'grupo')->map(fn ($v) => (float) $v)->all();
    }

    /**
     * @param  array<string, float>  $pesos
     * @param  array<string, float>  $variaciones
     * @return array{0: float, 1: list<array{categoria: string, peso: float, variacion: float, aporte: float}>}
     */
    private function calcular(array $pesos, array $variaciones): array
    {
        // Solo cuentan las categorías cuyo grupo tiene dato; sus pesos se reparten de nuevo entre ellas.
        $conDato = array_filter($pesos, fn ($p, $c) => isset($variaciones[Categoria::from($c)->grupoIpc()]), ARRAY_FILTER_USE_BOTH);
        $suma = array_sum($conDato);
        $aportes = [];
        $tuya = 0.0;
        foreach ($conDato as $c => $p) {
            $peso = $p / $suma;
            $variacion = $variaciones[Categoria::from($c)->grupoIpc()];
            $tuya += $peso * $variacion;
            $aportes[] = ['categoria' => Categoria::from($c)->etiqueta(), 'peso' => round($peso * 100, 1), 'variacion' => $variacion, 'aporte' => round($peso * $variacion, 2)];
        }
        usort($aportes, fn ($a, $b) => abs($b['aporte']) <=> abs($a['aporte']));

        return [round($tuya, 1), $aportes];
    }

    private function consumo(User $u, CarbonImmutable $mes)
    {
        return Movimiento::query()
            ->whereIn('cuenta_id', $u->cuentas()->select('id'))
            ->whereIn('categoria', array_map(fn (Categoria $c) => $c->value, Categoria::consumo()))
            ->whereBetween('fecha', [$mes->subMonthsNoOverflow(11)->startOfMonth()->toDateString(), $mes->endOfMonth()->toDateString()]);
    }
}
