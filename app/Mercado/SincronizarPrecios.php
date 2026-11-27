<?php

namespace App\Mercado;

use App\Models\Instrumento;
use App\Models\PrecioInstrumento;
use App\Models\Sincronizacion;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Precios diarios del catálogo, desde el último guardado (o un año y medio atrás).
 * Un instrumento que falla no borra nada ni para a los demás; el resultado dice cuáles fallaron.
 */
class SincronizarPrecios
{
    public function __construct(private FuentePrecios $fuente) {}

    public function ejecutar(): Sincronizacion
    {
        $filas = 0;
        $fallos = [];
        foreach (Instrumento::orderBy('id')->get() as $i) {
            try {
                $ultimo = $i->precios()->max('fecha');
                $desde = $ultimo ? CarbonImmutable::parse($ultimo)->subDays(5) : CarbonImmutable::today()->subMonths(18);
                $velas = array_map(fn ($v) => [...$v, 'instrumento_id' => $i->id], $this->fuente->historico($i, $desde));
                PrecioInstrumento::upsert($velas, ['instrumento_id', 'fecha'], ['apertura', 'maximo', 'minimo', 'cierre']);
                $filas += count($velas);
            } catch (Throwable $e) {
                report($e);
                $fallos[] = $i->simbolo;
            }
            if (! app()->runningUnitTests()) {
                usleep(300_000); // Peticiones espaciadas: la fuente es pública y gratuita.
            }
        }

        return Sincronizacion::create([
            'fuente' => 'precios',
            'estado' => $fallos === [] ? 'ok' : 'error',
            'filas' => $filas,
            'mensaje' => $fallos === [] ? null : 'Sin respuesta para: '.implode(', ', $fallos),
        ]);
    }
}
