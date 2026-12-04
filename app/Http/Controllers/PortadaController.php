<?php

namespace App\Http\Controllers;

use App\Demo\GenerarAnoDemo;
use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Importar\LeerValores;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

/**
 * La portada. Todo lo que enseña sale del año de ejemplo de Marta (los mismos datos que la cuenta de ejemplo):
 * la ciudad 3D con el gasto y el ahorro de cada mes y los fragmentos del panel con el mes pasado.
 */
class PortadaController extends Controller
{
    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    public function __invoke(Request $request, GenerarAnoDemo $generar): Response
    {
        $hoy = CarbonImmutable::today();
        $datos = Cache::remember('portada:v2:'.$hoy->toDateString(), now()->addHours(6), fn () => $this->datos($generar, $hoy));

        return Inertia::render('welcome', [
            ...$datos,
            'demo' => (bool) config('countit.demo'),
            'dentro' => $request->user() !== null,
        ]);
    }

    /** @return array<string, mixed> */
    private function datos(GenerarAnoDemo $generar, CarbonImmutable $hoy): array
    {
        $movs = array_merge(...array_values($generar->movimientos($hoy)));
        $mes = $hoy->subMonthNoOverflow();
        $clave = $mes->format('Y-m');
        $delMes = array_values(array_filter($movs, fn ($m) => str_starts_with($m['fecha'], $clave)));

        $ingresos = 0;
        $gastos = 0;
        $porCategoria = [];
        foreach ($delMes as $m) {
            if ($m['clase'] === 'ingreso') {
                $ingresos += $m['importe'];
            } elseif (in_array($m['clase'], ['consumo', 'hipoteca', 'impuesto'], true)) {
                $gastos -= $m['importe'];
                $c = (Categorizador::dePartida(LeerValores::normalizar($m['concepto'])) ?? Categoria::OtrosGastos)->etiqueta();
                $porCategoria[$c] = ($porCategoria[$c] ?? 0) - $m['importe'];
            }
        }
        arsort($porCategoria);

        // Gasto de consumo de cada día de las últimas 15 semanas, para el calendario.
        $desde = $hoy->subWeeks(15)->startOfWeek()->toDateString();
        $dias = [];
        foreach ($movs as $m) {
            if ($m['clase'] === 'consumo' && $m['fecha'] >= $desde) {
                $dias[$m['fecha']] = ($dias[$m['fecha']] ?? 0) - $m['importe'];
            }
        }
        ksort($dias);

        // Gasto de consumo de cada uno de los últimos 365 días (el más antiguo primero), para la portada.
        $porDia = [];
        foreach ($movs as $m) {
            if ($m['clase'] === 'consumo') {
                $porDia[$m['fecha']] = ($porDia[$m['fecha']] ?? 0) - $m['importe'];
            }
        }
        $ano = [];
        for ($i = 364; $i >= 0; $i--) {
            $ano[] = max(0, $porDia[$hoy->subDays($i)->toDateString()] ?? 0);
        }

        $ejemplos = [];
        foreach (['MERCADONA', 'NETFLIX', 'IBERDROLA', 'BIZUM'] as $busca) {
            foreach ($delMes as $m) {
                if (str_contains($m['concepto'], $busca)) {
                    $c = Categorizador::dePartida(LeerValores::normalizar($m['concepto']));
                    $ejemplos[] = ['fecha' => $m['fecha'], 'concepto' => $m['concepto'], 'importe' => $m['importe'], 'categoria' => $c?->etiqueta()];
                    break;
                }
            }
        }

        return [
            'resumenMensual' => $generar->resumenMensual($hoy->subMonthNoOverflow()->endOfMonth()->startOfDay()),
            'mes' => [
                'etiqueta' => self::MESES[$mes->month - 1].' de '.$mes->year,
                'ingresos' => $ingresos,
                'gastos' => $gastos,
                'ahorro' => $ingresos - $gastos,
                'categorias' => array_map(fn ($e, $t) => ['etiqueta' => $e, 'total' => $t], array_keys(array_slice($porCategoria, 0, 6)), array_slice($porCategoria, 0, 6)),
            ],
            'dias' => array_map(fn ($f, $v) => [$f, $v], array_keys($dias), $dias),
            'ejemplos' => $ejemplos,
            'ano' => $ano,
        ];
    }
}
