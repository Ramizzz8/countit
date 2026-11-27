<?php

namespace App\Mercado;

use App\Models\Euribor;
use App\Models\Sincronizacion;
use Carbon\CarbonImmutable;
use Throwable;

/** Euríbor a 12 meses del BCE, mensual, con cinco años de historia. Si falla, conserva lo guardado. */
class SincronizarEuribor
{
    public function __construct(private ClienteBce $bce) {}

    public function ejecutar(): Sincronizacion
    {
        try {
            $filas = $this->bce->euribor(CarbonImmutable::today()->subYears(5));
            Euribor::upsert($filas, ['periodo'], ['valor']);

            return Sincronizacion::create(['fuente' => 'euribor', 'estado' => 'ok', 'filas' => count($filas)]);
        } catch (Throwable $e) {
            report($e);

            return Sincronizacion::create(['fuente' => 'euribor', 'estado' => 'error', 'mensaje' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
