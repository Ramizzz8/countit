<?php

namespace App\Http\Controllers;

use App\Finanzas\Periodo;
use App\Finanzas\ResumenGastos;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** En qué se va el dinero: categorías, cada día del año y mes a mes. */
class GastosController extends Controller
{
    public function __invoke(Request $request, ResumenGastos $gastos): Response
    {
        $u = $request->user();
        $periodo = Periodo::desdePeticion($request);
        $hoy = CarbonImmutable::today();
        $ano = $request->integer('ano', $hoy->year);

        return Inertia::render('gastos', [
            'vacio' => ! $u->movimientos()->exists(),
            'periodo' => $periodo->toArray(),
            'porCategoria' => $gastos->porCategoria($u, $periodo),
            'ano' => $ano,
            'porDia' => $gastos->porDia($u, $ano),
            'porMes' => $gastos->porMes($u, $hoy, 12),
        ]);
    }
}
