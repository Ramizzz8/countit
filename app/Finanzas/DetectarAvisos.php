<?php

namespace App\Finanzas;

use App\Models\Aviso;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Avisos que se calculan solos a partir de los movimientos:
 * - suscripción: el mismo comercio cobra un importe parecido (±15 % de la mediana) cada mes, al menos 3 veces;
 * - subida: el último cargo de una suscripción es más de un 2 % mayor que la mediana de los anteriores;
 * - gasto raro (últimos 90 días): por encima de la media + 3 desviaciones de su categoría (con 8 o más
 *   movimientos), o un comercio nuevo con 300 € o más;
 * - Euríbor: hay hipoteca y su revisión es dentro de 2 meses o menos.
 * Los avisos descartados no vuelven: se actualizan sus datos pero siguen descartados.
 */
class DetectarAvisos
{
    private const NO_SUSCRIPCION = [Categoria::Hipoteca, Categoria::Transferencias, Categoria::Ahorro, Categoria::Impuestos, Categoria::Ingresos];

    public function __construct(private CuotaHipoteca $cuota) {}

    public function para(User $u): int
    {
        $hoy = CarbonImmutable::today();
        $gastos = Movimiento::query()->whereIn('cuenta_id', $u->cuentas()->select('id'))
            ->where('importe_centimos', '<', 0)
            ->where('fecha', '>=', $hoy->subMonths(13)->toDateString())
            ->orderBy('fecha')->orderBy('id')->get(['id', 'fecha', 'concepto', 'concepto_normalizado', 'importe_centimos', 'categoria']);

        $avisos = [
            ...$this->suscripciones($gastos),
            ...$this->raros($gastos, $hoy),
            ...$this->euribor($u, $hoy),
        ];
        foreach ($avisos as $a) {
            Aviso::updateOrCreate(['user_id' => $u->id, 'clave' => $a['clave']], $a);
        }

        return count($avisos);
    }

    /** @return list<array<string, mixed>> */
    private function suscripciones(Collection $gastos): array
    {
        $avisos = [];
        $porComercio = $gastos->reject(fn ($m) => in_array($m->categoria, self::NO_SUSCRIPCION, true))
            ->groupBy(fn ($m) => Categorizador::comercio($m->concepto_normalizado))->forget('');

        foreach ($porComercio as $comercio => $movs) {
            if ($movs->count() < 3) {
                continue;
            }
            $importes = $movs->map(fn ($m) => -$m->importe_centimos)->values();
            $mediana = self::mediana($importes->all());
            $estables = $importes->filter(fn ($v) => abs($v - $mediana) <= $mediana * 0.15)->count();
            $intervalos = $movs->values()->sliding(2)->map(fn ($p) => $p->first()->fecha->diffInDays($p->last()->fecha))->values()->all();
            $intervalo = self::mediana($intervalos);
            // Un cargo al mes: intervalos de 26 a 35 días y casi todos los importes parecidos, sin dos cobros el mismo mes.
            $mensual = $intervalo >= 26 && $intervalo <= 35 && min($intervalos) >= 20;
            if (! $mensual || $estables < $importes->count() * 0.75) {
                continue;
            }

            $ultimo = $movs->last();
            $importe = -$ultimo->importe_centimos;
            $nombre = self::nombre($ultimo->concepto, $comercio);
            $avisos[] = [
                'tipo' => 'suscripcion',
                'clave' => "suscripcion:{$comercio}",
                'titulo' => "{$nombre}: ".Dinero::texto($importe).' al mes',
                'detalle' => 'Cobro mensual. Al año son '.Dinero::texto($importe * 12).'. Próximo cargo hacia el '.$ultimo->fecha->addDays((int) $intervalo)->format('d/m').'.',
                'datos' => ['comercio' => $nombre, 'al_mes' => $importe, 'al_ano' => $importe * 12, 'proximo' => $ultimo->fecha->addDays((int) $intervalo)->toDateString()],
            ];

            $anteriores = $importes->slice(0, -1)->all();
            $antes = self::mediana($anteriores);
            if ($importe > $antes * 1.02) {
                $avisos[] = [
                    'tipo' => 'subida',
                    'clave' => "subida:{$comercio}:".$ultimo->fecha->format('Y-m'),
                    'titulo' => "{$nombre} ha subido de ".Dinero::texto((int) $antes).' a '.Dinero::texto($importe),
                    'detalle' => 'Son '.Dinero::texto((int) (($importe - $antes) * 12)).' más al año.',
                    'datos' => ['comercio' => $nombre, 'antes' => (int) $antes, 'ahora' => $importe],
                ];
            }
        }

        return $avisos;
    }

    /** @return list<array<string, mixed>> */
    private function raros(Collection $gastos, CarbonImmutable $hoy): array
    {
        $avisos = [];
        $desde = $hoy->subDays(90);
        $consumo = $gastos->filter(fn ($m) => $m->categoria->esConsumo());
        $vistosAntes = $gastos->filter(fn ($m) => $m->fecha->lt($desde))->map(fn ($m) => Categorizador::comercio($m->concepto_normalizado))->unique()->flip();

        foreach ($consumo->groupBy(fn ($m) => $m->categoria->value) as $movs) {
            $importes = $movs->map(fn ($m) => -$m->importe_centimos);
            $n = $importes->count();
            $media = $importes->avg();
            $desviacion = $n > 1 ? sqrt($importes->map(fn ($v) => ($v - $media) ** 2)->sum() / ($n - 1)) : 0;

            foreach ($movs->filter(fn ($m) => $m->fecha->gte($desde)) as $m) {
                $importe = -$m->importe_centimos;
                $comercio = Categorizador::comercio($m->concepto_normalizado);
                $porEstadistica = $n >= 8 && $importe > $media + 3 * $desviacion;
                $nuevoYCaro = $importe >= 30000 && ! isset($vistosAntes[$comercio]);
                if ($porEstadistica || $nuevoYCaro) {
                    $avisos[] = [
                        'tipo' => 'gasto_raro',
                        'clave' => "raro:{$m->id}",
                        'titulo' => "{$m->concepto}: ".Dinero::texto($importe),
                        'detalle' => $porEstadistica
                            ? 'Muy por encima de lo normal en '.$m->categoria->etiqueta().' (media '.Dinero::texto((int) $media).'). Fecha: '.$m->fecha->format('d/m/Y').'.'
                            : 'Un comercio nuevo con un importe alto. Fecha: '.$m->fecha->format('d/m/Y').'.',
                        'datos' => ['movimiento_id' => $m->id, 'importe' => $importe, 'media' => (int) $media],
                    ];
                }
            }
        }

        return $avisos;
    }

    /** @return list<array<string, mixed>> */
    private function euribor(User $u, CarbonImmutable $hoy): array
    {
        $h = $u->hipoteca;
        if (! $h) {
            return [];
        }
        $revision = CuotaHipoteca::proximaRevision($h);
        $c = $this->cuota->comparar($h);
        if (! $c || $revision->gt($hoy->addMonths(2)->endOfMonth())) {
            return [];
        }

        return [[
            'tipo' => 'euribor',
            'clave' => 'euribor:'.$revision->format('Y'),
            'titulo' => 'Tu hipoteca se revisa en '.$revision->locale('es')->translatedFormat('F'),
            'detalle' => 'Con el último Euríbor la cuota pasaría de '.Dinero::texto($c['cuota_actual']).' a '.Dinero::texto($c['cuota_nueva']).' (estimación).',
            'datos' => $c,
        ]];
    }

    /** Un nombre legible del comercio a partir del concepto original: sin «COMPRA TARJ.», «RECIBO» ni números. */
    private static function nombre(string $concepto, string $comercio): string
    {
        $t = preg_replace('/^(COMPRA\s+TARJ\.?|COMPRA|RECIBO|PAGO\s+MOVIL\s+EN|PAGO)\s+/iu', '', trim($concepto));
        $palabras = array_values(array_filter(preg_split('/\s+/u', $t), fn ($p) => ! preg_match('/\d/', $p)));
        $nombre = implode(' ', array_slice($palabras, 0, 2));

        return $nombre === '' ? ucfirst(mb_strtolower($comercio)) : mb_convert_case(mb_strtolower($nombre), MB_CASE_TITLE);
    }

    /** @param  list<int|float>  $valores */
    private static function mediana(array $valores): float
    {
        if ($valores === []) {
            return 0;
        }
        sort($valores);
        $n = count($valores);

        return $n % 2 ? (float) $valores[intdiv($n, 2)] : ($valores[$n / 2 - 1] + $valores[$n / 2]) / 2;
    }
}
