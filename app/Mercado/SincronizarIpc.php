<?php

namespace App\Mercado;

use App\Models\IndiceIpc;
use App\Models\Sincronizacion;
use Throwable;

/** Copia diaria de los índices del INE. Si falla, no toca lo guardado y deja constancia del error. */
class SincronizarIpc
{
    public function __construct(private ClienteIne $ine) {}

    public function ejecutar(): Sincronizacion
    {
        try {
            $filas = $this->ine->indices();
            IndiceIpc::upsert($filas, ['grupo', 'periodo'], ['indice', 'variacion_anual']);

            return Sincronizacion::create(['fuente' => 'ine', 'estado' => 'ok', 'filas' => count($filas)]);
        } catch (Throwable $e) {
            report($e);

            return Sincronizacion::create(['fuente' => 'ine', 'estado' => 'error', 'mensaje' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
