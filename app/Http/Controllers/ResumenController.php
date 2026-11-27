<?php

namespace App\Http\Controllers;

use App\Finanzas\Categoria;
use App\Finanzas\FlujoDinero;
use App\Finanzas\Patrimonio;
use App\Finanzas\Periodo;
use App\Finanzas\Saldos;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** La pantalla de inicio: patrimonio, a dónde fue el dinero del periodo y cómo va el mes. */
class ResumenController extends Controller
{
    public function __invoke(Request $request, Patrimonio $patrimonio, FlujoDinero $flujo, Saldos $saldos): Response
    {
        $u = $request->user();
        $periodo = Periodo::desdePeticion($request);
        $hoy = CarbonImmutable::today();
        $vacio = ! $u->movimientos()->exists();

        $serie = $vacio ? [] : $patrimonio->serie($u, $hoy->subYear(), $hoy);
        $actual = end($serie)['neto'] ?? 0;
        $hace30 = $serie[max(0, count($serie) - 31)]['neto'] ?? $actual;
        $f = $flujo->para($u, $periodo);

        return Inertia::render('resumen', [
            'vacio' => $vacio,
            'periodo' => $periodo->toArray(),
            'patrimonio' => [
                'actual' => $actual,
                'variacion30' => $actual - $hace30,
                'serie' => array_map(fn ($p) => ['fecha' => $p['fecha'], 'neto' => $p['neto']], $serie),
            ],
            'cuentas' => $u->cuentas()->orderBy('id')->get()->map(fn (Cuenta $c) => [
                'id' => $c->id, 'nombre' => $c->nombre, 'tipo' => $c->tipo, 'saldo' => $saldos->actual($c),
            ]),
            'flujo' => $f,
            'tasaAhorro' => $f['ingresos'] > 0 ? round($f['ahorro'] / $f['ingresos'] * 100, 1) : null,
            'gastoMes' => $this->gastoMes($u, $hoy),
            'avisos' => $u->avisos()->whereNull('descartado_en')->where('tipo', '!=', 'suscripcion')->latest('updated_at')->limit(3)->get(['id', 'tipo', 'titulo', 'detalle']),
            'ultimos' => $u->movimientos()->with('cuenta:id,nombre')->orderByDesc('fecha')->orderByDesc('movimientos.id')->limit(7)
                ->get(['movimientos.*'])->map(fn (Movimiento $m) => [
                    'id' => $m->id, 'fecha' => $m->fecha->toDateString(), 'concepto' => $m->concepto,
                    'categoria' => $m->categoria->etiqueta(), 'importe' => $m->importe_centimos,
                ]),
        ]);
    }

    /** @return array{actual: int, media: int, meses: int} gasto de consumo de este mes frente a la media de los 6 anteriores */
    private function gastoMes(User $u, CarbonImmutable $hoy): array
    {
        $consumo = array_map(fn (Categoria $c) => $c->value, Categoria::consumo());
        $porMes = $u->movimientos()->whereIn('categoria', $consumo)
            ->where('fecha', '>=', $hoy->subMonthsNoOverflow(6)->startOfMonth()->toDateString())
            ->selectRaw("strftime('%Y-%m', fecha) as mes, -SUM(importe_centimos) as total")
            ->groupBy('mes')->pluck('total', 'mes');
        $este = (int) ($porMes[$hoy->format('Y-m')] ?? 0);
        $anteriores = $porMes->except($hoy->format('Y-m'))->map(fn ($v) => (int) $v);

        return ['actual' => $este, 'media' => $anteriores->isEmpty() ? 0 : (int) round($anteriores->avg()), 'meses' => $anteriores->count()];
    }
}
