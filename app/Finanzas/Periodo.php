<?php

namespace App\Finanzas;

use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** El periodo que mira el panel: este mes, los últimos 3 o 12 meses, o unas fechas a mano. */
final readonly class Periodo
{
    public const TIPOS = ['mes', 'anterior', 'trimestre', 'ano', 'personalizado'];

    public function __construct(public CarbonImmutable $desde, public CarbonImmutable $hasta, public string $tipo) {}

    /** Por defecto, el mes pasado: el mes en curso aún no tiene la nómina y saldría en déficit. */
    public static function desdePeticion(Request $r, string $porDefecto = 'anterior'): self
    {
        return self::desde($r->only(['periodo', 'desde', 'hasta']), $porDefecto);
    }

    /** @param  array<string, mixed>  $p */
    public static function desde(array $p, string $porDefecto = 'mes'): self
    {
        $hoy = CarbonImmutable::today();
        $tipo = in_array($p['periodo'] ?? null, self::TIPOS, true) ? $p['periodo'] : $porDefecto;
        $finMes = $hoy->endOfMonth()->startOfDay();

        if ($tipo === 'personalizado') {
            $a = self::fecha($p['desde'] ?? null);
            $b = self::fecha($p['hasta'] ?? null);
            if ($a && $b) {
                return $a->lte($b) ? new self($a, $b, $tipo) : new self($b, $a, $tipo);
            }
            $tipo = 'mes';
        }

        return match ($tipo) {
            'anterior' => new self($hoy->subMonthNoOverflow()->startOfMonth(), $hoy->subMonthNoOverflow()->endOfMonth()->startOfDay(), $tipo),
            'trimestre' => new self($hoy->subMonthsNoOverflow(2)->startOfMonth(), $finMes, $tipo),
            'ano' => new self($hoy->subMonthsNoOverflow(11)->startOfMonth(), $finMes, $tipo),
            default => new self($hoy->startOfMonth(), $finMes, 'mes'),
        };
    }

    /** @return array{desde: string, hasta: string, tipo: string} */
    public function toArray(): array
    {
        return ['desde' => $this->desde->toDateString(), 'hasta' => $this->hasta->toDateString(), 'tipo' => $this->tipo];
    }

    private static function fecha(mixed $v): ?CarbonImmutable
    {
        if (! is_string($v) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) {
            return null;
        }
        try {
            return CarbonImmutable::createFromFormat('!Y-m-d', $v) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
