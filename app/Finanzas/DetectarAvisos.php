<?php

namespace App\Finanzas;

use App\Models\Aviso;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Avisos que se calculan solos a partir de los movimientos:
 * - suscripción: el mismo comercio cobra un importe parecido (±15 % de la mediana) cada mes o cada año, al menos
 *   3 veces y sigue cobrando;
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
        // 38 meses: hacen falta tres cargos para reconocer una suscripción anual.
        $todos = Movimiento::query()->whereIn('cuenta_id', $u->cuentas()->select('id'))
            ->where('importe_centimos', '<', 0)
            ->where('fecha', '>=', $hoy->subMonths(38)->toDateString())
            ->orderBy('fecha')->orderBy('id')->get(['id', 'fecha', 'concepto', 'concepto_normalizado', 'importe_centimos', 'categoria']);
        $ultimoAno = $todos->filter(fn ($m) => $m->fecha->gte($hoy->subMonths(13)));

        $avisos = [
            ...$this->suscripciones($todos, $hoy),
            ...$this->raros($ultimoAno, $hoy),
            ...$this->euribor($u, $hoy),
        ];
        foreach ($avisos as $a) {
            Aviso::updateOrCreate(['user_id' => $u->id, 'clave' => $a['clave']], $a);
        }
        // Lo que ya no se detecta (suscripción cancelada, movimientos borrados…) deja de avisar.
        // Los descartados se conservan para que no vuelvan.
        $u->avisos()->whereNull('descartado_en')->whereNotIn('clave', array_column($avisos, 'clave'))->delete();

        return count($avisos);
    }

    /** @return list<array<string, mixed>> */
    private function suscripciones(Collection $gastos, CarbonImmutable $hoy): array
    {
        $avisos = [];
        $porComercio = $gastos->reject(fn ($m) => in_array($m->categoria, self::NO_SUSCRIPCION, true))
            ->groupBy(fn ($m) => Categorizador::comercio($m->concepto_normalizado))->forget('');

        foreach ($porComercio as $comercio => $todos) {
            // Mensual: se mira el último año y sigue viva si cobró en los últimos 45 días.
            $recientes = $todos->filter(fn ($m) => $m->fecha->gte($hoy->subMonths(13)))->values();
            if ($this->periodica($recientes, 26, 35, 20) && $recientes->last()->fecha->gte($hoy->subDays(45))) {
                array_push($avisos, ...$this->avisosDeSuscripcion((string) $comercio, $recientes, false));

                continue;
            }
            // Anual: tres cargos separados un año, el último hace menos de 13 meses.
            $todos = $todos->values();
            if ($this->periodica($todos, 350, 380, 300) && $todos->last()->fecha->gte($hoy->subDays(400))) {
                array_push($avisos, ...$this->avisosDeSuscripcion((string) $comercio, $todos, true));
            }
        }

        return $avisos;
    }

    /** Al menos 3 cargos, a intervalos regulares y casi todos de importe parecido (±15 %). */
    private function periodica(Collection $movs, int $desde, int $hasta, int $minimo): bool
    {
        if ($movs->count() < 3) {
            return false;
        }
        $importes = $movs->map(fn ($m) => -$m->importe_centimos);
        $mediana = self::mediana($importes->all());
        $estables = $importes->filter(fn ($v) => abs($v - $mediana) <= $mediana * 0.15)->count();
        $intervalos = $movs->sliding(2)->map(fn ($p) => $p->first()->fecha->diffInDays($p->last()->fecha))->values()->all();
        $intervalo = self::mediana($intervalos);

        return $intervalo >= $desde && $intervalo <= $hasta && min($intervalos) >= $minimo && $estables >= $importes->count() * 0.75;
    }

    /** @return list<array<string, mixed>> */
    private function avisosDeSuscripcion(string $comercio, Collection $movs, bool $anual): array
    {
        $ultimo = $movs->last();
        $importe = -$ultimo->importe_centimos;
        $alMes = $anual ? (int) round($importe / 12) : $importe;
        $alAno = $anual ? $importe : $importe * 12;
        $dias = (int) self::mediana($movs->sliding(2)->map(fn ($p) => $p->first()->fecha->diffInDays($p->last()->fecha))->values()->all());
        $proximo = $anual ? $ultimo->fecha->addYear() : $ultimo->fecha->addDays($dias);
        $nombre = self::nombre($ultimo->concepto, $comercio);

        $avisos = [[
            'tipo' => 'suscripcion',
            'clave' => "suscripcion:{$comercio}",
            'titulo' => "{$nombre}: ".Dinero::texto($importe).($anual ? ' al año' : ' al mes'),
            'detalle' => ($anual ? 'Cobro anual. Al mes son '.Dinero::texto($alMes) : 'Cobro mensual. Al año son '.Dinero::texto($alAno)).'. Próximo cargo hacia el '.$proximo->format('d/m/Y').'.',
            'datos' => ['comercio' => $nombre, 'al_mes' => $alMes, 'al_ano' => $alAno, 'proximo' => $proximo->toDateString()],
        ]];

        $antes = self::mediana($movs->slice(0, -1)->map(fn ($m) => -$m->importe_centimos)->all());
        if ($importe > $antes * 1.02) {
            $avisos[] = [
                'tipo' => 'subida',
                'clave' => "subida:{$comercio}:".$ultimo->fecha->format('Y-m'),
                'titulo' => "{$nombre} ha subido de ".Dinero::texto((int) $antes).' a '.Dinero::texto($importe),
                'detalle' => 'Son '.Dinero::texto((int) (($importe - $antes) * ($anual ? 1 : 12))).' más al año.',
                'datos' => ['comercio' => $nombre, 'antes' => (int) $antes, 'ahora' => $importe],
            ];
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
