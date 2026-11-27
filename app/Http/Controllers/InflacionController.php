<?php

namespace App\Http\Controllers;

use App\Finanzas\InflacionPersonal;
use App\Models\Sincronizacion;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tu inflación real frente al IPC del INE. */
class InflacionController extends Controller
{
    public function __invoke(Request $request, InflacionPersonal $inflacion): Response
    {
        $u = $request->user();
        $r = $inflacion->para($u);
        $motivo = null;
        if ($r === null) {
            $motivo = $inflacion->ultimoMesConGrupos() === null ? 'sin_datos_ine' : 'pocos_meses';
        }

        return Inertia::render('inflacion', [
            'vacio' => ! $u->movimientos()->exists(),
            'inflacion' => $r,
            'motivo' => $motivo,
            'meses' => $inflacion->mesesConGasto($u),
            'actualizado' => Sincronizacion::where('fuente', 'ine')->where('estado', 'ok')->latest('id')->value('created_at')?->toDateString(),
        ]);
    }
}
