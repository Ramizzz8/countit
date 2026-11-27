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
            // Solo se actualiza lo que viene: un dato que falte en la respuesta no borra el guardado.
            $porColumnas = collect($filas)->groupBy(fn ($f) => implode(',', array_keys(array_filter(
                ['indice' => $f['indice'], 'variacion_anual' => $f['variacion_anual']], fn ($v) => $v !== null))));
            foreach ($porColumnas as $columnas => $grupo) {
                if ($columnas !== '') {
                    IndiceIpc::upsert($grupo->all(), ['grupo', 'periodo'], explode(',', $columnas));
                }
            }

            return Sincronizacion::create(['fuente' => 'ine', 'estado' => 'ok', 'filas' => count($filas)]);
        } catch (Throwable $e) {
            report($e);

            return Sincronizacion::create(['fuente' => 'ine', 'estado' => 'error', 'mensaje' => mb_substr($e->getMessage(), 0, 500)]);
        }
    }
}
