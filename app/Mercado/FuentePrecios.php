<?php

namespace App\Mercado;

use App\Models\Instrumento;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Precios diarios (apertura, máximo, mínimo, cierre) desde el gráfico público de Yahoo Finance, sin clave.
 * Solo se pide una vez al día por instrumento; lo guardado sirve si la fuente no responde.
 */
class FuentePrecios
{
    /** @return list<array{fecha: string, apertura: float, maximo: float, minimo: float, cierre: float}> */
    public function historico(Instrumento $i, CarbonImmutable $desde): array
    {
        $r = Http::timeout(20)->withHeaders(['User-Agent' => 'Mozilla/5.0 (Countit)'])
            ->get('https://query1.finance.yahoo.com/v8/finance/chart/'.rawurlencode($i->simbolo_fuente), [
                'period1' => $desde->startOfDay()->getTimestamp(),
                'period2' => CarbonImmutable::now()->getTimestamp(),
                'interval' => '1d',
            ]);
        if (! $r->successful()) {
            throw new RuntimeException("Precios de {$i->simbolo}: la fuente ha respondido con {$r->status()}.");
        }
        $datos = $r->json('chart.result.0');
        $tiempos = $datos['timestamp'] ?? null;
        $q = $datos['indicators']['quote'][0] ?? null;
        if (! is_array($tiempos) || ! is_array($q)) {
            throw new RuntimeException("Precios de {$i->simbolo}: respuesta con otra forma.");
        }

        $velas = [];
        foreach ($tiempos as $k => $t) {
            $o = $q['open'][$k] ?? null;
            $h = $q['high'][$k] ?? null;
            $l = $q['low'][$k] ?? null;
            $c = $q['close'][$k] ?? null;
            if ($o === null || $h === null || $l === null || $c === null) {
                continue;
            }
            $velas[gmdate('Y-m-d', (int) $t)] = [
                'fecha' => gmdate('Y-m-d', (int) $t),
                'apertura' => round((float) $o, 4), 'maximo' => round((float) $h, 4), 'minimo' => round((float) $l, 4), 'cierre' => round((float) $c, 4),
            ];
        }

        return array_values($velas);
    }
}
