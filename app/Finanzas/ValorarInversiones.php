<?php

namespace App\Finanzas;

use App\Models\Posicion;
use App\Models\PrecioInstrumento;
use App\Models\TipoCambio;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * Valora las posiciones en euros: último precio de cierre guardado × participaciones, y lo que cotiza en otra
 * divisa se pasa a euros con el tipo del BCE de ese mismo día (o el anterior disponible).
 */
class ValorarInversiones
{
    /** @var array<string, array<string, float>> */
    private array $tipos = [];

    /**
     * @return list<array{id: int, instrumento_id: int, simbolo: string, nombre: string, participaciones: float, precio: ?float, precio_medio: float,
     *                    divisa: string, valor: ?int, coste: int, ganancia: ?int, ganancia_pct: ?float, fecha_precio: ?string, fecha_compra: string}>
     */
    public function posiciones(User $u): array
    {
        return $u->posiciones()->with('instrumento')->orderBy('id')->get()->map(function (Posicion $p) {
            $i = $p->instrumento;
            $precio = PrecioInstrumento::where('instrumento_id', $i->id)->orderByDesc('fecha')->first();
            $coste = $this->aEuros($p->participaciones * $p->precio_medio, $i->divisa, $p->fecha_compra);
            $valor = $precio ? $this->aEuros($p->participaciones * $precio->cierre, $i->divisa, $precio->fecha) : null;

            return [
                'id' => $p->id,
                'instrumento_id' => $i->id,
                'simbolo' => $i->simbolo,
                'nombre' => $i->nombre,
                'participaciones' => $p->participaciones,
                'precio' => $precio?->cierre,
                'precio_medio' => $p->precio_medio,
                'divisa' => $i->divisa,
                'valor' => $valor,
                'coste' => $coste,
                'ganancia' => $valor === null ? null : $valor - $coste,
                'ganancia_pct' => $valor === null || $coste === 0 ? null : round(($valor - $coste) / $coste * 100, 2),
                'fecha_precio' => $precio?->fecha->toDateString(),
                'fecha_compra' => $p->fecha_compra->toDateString(),
            ];
        })->all();
    }

    public function valorAlDia(User $u, CarbonImmutable $dia): int
    {
        return $this->serie($u, $dia, $dia)[$dia->toDateString()] ?? 0;
    }

    /** @return array<string, int> valor en céntimos de euro de todas las posiciones cada día del intervalo */
    public function serie(User $u, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $posiciones = $u->posiciones()->with('instrumento')->get();
        $serie = [];
        for ($d = $desde; $d->lte($hasta); $d = $d->addDay()) {
            $serie[$d->toDateString()] = 0;
        }
        foreach ($posiciones as $p) {
            $i = $p->instrumento;
            // Último cierre conocido en cada día (los fines de semana se arrastra el del viernes).
            $precios = PrecioInstrumento::where('instrumento_id', $i->id)->where('fecha', '<=', $hasta->toDateString())
                ->orderBy('fecha')->pluck('cierre', 'fecha')->mapWithKeys(fn ($v, $k) => [substr((string) $k, 0, 10) => (float) $v])->all();
            $ultimo = null;
            foreach ($precios as $f => $c) {
                if ($f < $desde->toDateString()) {
                    $ultimo = [$f, $c];
                }
            }
            foreach (array_keys($serie) as $dia) {
                if (isset($precios[$dia])) {
                    $ultimo = [$dia, $precios[$dia]];
                }
                if ($ultimo && $dia >= $p->fecha_compra->toDateString()) {
                    $serie[$dia] += $this->aEuros($p->participaciones * $ultimo[1], $i->divisa, CarbonImmutable::parse($ultimo[0]));
                }
            }
        }

        return $serie;
    }

    /** Importe en la divisa del instrumento → céntimos de euro. */
    public function aEuros(float $importe, string $divisa, CarbonImmutable $dia): int
    {
        if ($divisa === 'EUR') {
            return (int) round($importe * 100);
        }
        $tipo = $this->tipo($divisa, $dia);

        return $tipo ? (int) round($importe / $tipo * 100) : 0;
    }

    private function tipo(string $divisa, CarbonImmutable $dia): ?float
    {
        $clave = $dia->toDateString();
        if (! isset($this->tipos[$divisa][$clave])) {
            $t = TipoCambio::where('divisa', $divisa)->where('fecha', '<=', $clave)->orderByDesc('fecha')->value('por_euro')
                ?? TipoCambio::where('divisa', $divisa)->orderBy('fecha')->value('por_euro');
            $this->tipos[$divisa][$clave] = $t === null ? 0.0 : (float) $t;
        }

        return $this->tipos[$divisa][$clave] ?: null;
    }
}
