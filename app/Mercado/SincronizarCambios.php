<?php

namespace App\Mercado;

use App\Models\Sincronizacion;
use App\Models\TipoCambio;
use Carbon\CarbonImmutable;
use Throwable;

/** Tipos de cambio de referencia del BCE (USD, GBP, CHF), desde el último guardado o un año atrás. */
class SincronizarCambios
{
    public const DIVISAS = ['USD', 'GBP', 'CHF'];

    public function __construct(private ClienteBce $bce) {}

    public function ejecutar(): Sincronizacion
    {
        try {
            $ultimo = TipoCambio::max('fecha');
            $desde = $ultimo ? CarbonImmutable::parse($ultimo)->subDays(3) : CarbonImmutable::today()->subYears(2);
            $filas = $this->bce->cambios(self::DIVISAS, $desde);
            TipoCambio::upsert($filas, ['divisa', 'fecha'], ['por_euro']);

            return Sincronizacion::create(['fuente' => 'bce', 'estado' => 'ok', 'filas' => count($filas)]);
        } catch (Throwable $e) {
            report($e);

            return Sincronizacion::create(['fuente' => 'bce', 'estado' => 'error', 'mensaje' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
