<?php

namespace App\Finanzas;

use App\Models\Euribor;
use App\Models\Hipoteca;
use Carbon\CarbonImmutable;

/**
 * Cuota de una hipoteca variable (sistema francés) con el Euríbor de hace un año frente al último publicado.
 * Es una estimación: el banco usa el Euríbor de un mes concreto antes de la revisión.
 */
class CuotaHipoteca
{
    /** Cuota mensual en céntimos: capital · i / (1 − (1 + i)^−n), con i = tipo / 1200 y n = años · 12. */
    public static function cuota(int $capitalCentimos, int $anos, float $tipoAnual): int
    {
        $n = max(1, $anos * 12);
        $i = $tipoAnual / 1200;
        $cuota = $i == 0.0 ? $capitalCentimos / $n : $capitalCentimos * $i / (1 - (1 + $i) ** -$n);

        return (int) round($cuota);
    }

    /**
     * @return array{euribor_anterior: float, euribor_ultimo: float, cuota_actual: int, cuota_nueva: int,
     *               diferencia_mes: int, diferencia_ano: int, fecha_dato: string, proxima_revision: string}|null
     */
    public function comparar(Hipoteca $h): ?array
    {
        $ultimo = Euribor::orderByDesc('periodo')->first();
        if (! $ultimo) {
            return null;
        }
        $anterior = Euribor::where('periodo', '<=', $ultimo->periodo->subYear()->toDateString())->orderByDesc('periodo')->first()
            ?? Euribor::orderBy('periodo')->first();

        $actual = self::cuota($h->capital_pendiente_centimos, $h->anos_restantes, $anterior->valor + $h->diferencial);
        $nueva = self::cuota($h->capital_pendiente_centimos, $h->anos_restantes, $ultimo->valor + $h->diferencial);

        return [
            'euribor_anterior' => $anterior->valor,
            'euribor_ultimo' => $ultimo->valor,
            'cuota_actual' => $actual,
            'cuota_nueva' => $nueva,
            'diferencia_mes' => $nueva - $actual,
            'diferencia_ano' => ($nueva - $actual) * 12,
            'fecha_dato' => $ultimo->periodo->format('Y-m'),
            'proxima_revision' => self::proximaRevision($h)->format('Y-m'),
        ];
    }

    public static function proximaRevision(Hipoteca $h): CarbonImmutable
    {
        $hoy = CarbonImmutable::today();
        $revision = $hoy->setDate($hoy->year, $h->mes_revision, 1);

        return $revision->lte($hoy->startOfMonth()) ? $revision->addYear() : $revision;
    }
}
