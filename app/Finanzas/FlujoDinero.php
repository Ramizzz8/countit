<?php

namespace App\Finanzas;

use App\Models\User;

/**
 * El dinero del periodo como un flujo: fuentes de ingreso → «Ingresos» → cada categoría de gasto y «Ahorro».
 * Ahorro = ingresos − gastos (consumo, hipoteca, impuestos y lo que esté sin categoría). Los traspasos entre
 * cuentas propias y lo que va a ahorro o inversión no son gasto: quedan dentro del ahorro.
 */
class FlujoDinero
{
    private const FUERA = [Categoria::Ingresos, Categoria::Transferencias, Categoria::Ahorro];

    /**
     * @return array{nodos: list<array{nombre: string}>, enlaces: list<array{origen: string, destino: string, valor: int}>,
     *               ingresos: int, gastos: int, ahorro: int}
     */
    public function para(User $u, Periodo $p): array
    {
        $movs = $u->movimientos()
            ->whereBetween('fecha', [$p->desde->toDateString(), $p->hasta->toDateString()])
            ->get(['movimientos.categoria', 'movimientos.importe_centimos', 'movimientos.concepto_normalizado']);

        $fuentes = [];
        $porCategoria = [];
        foreach ($movs as $m) {
            if ($m->categoria === Categoria::Ingresos) {
                if ($m->importe_centimos > 0) {
                    $fuente = str_contains($m->concepto_normalizado, 'NOMINA') ? 'Nómina' : 'Otros ingresos';
                    $fuentes[$fuente] = ($fuentes[$fuente] ?? 0) + $m->importe_centimos;
                }
            } elseif (! in_array($m->categoria, self::FUERA, true)) {
                // Un gasto resta; una devolución en la misma categoría lo compensa.
                $porCategoria[$m->categoria->etiqueta()] = ($porCategoria[$m->categoria->etiqueta()] ?? 0) - $m->importe_centimos;
            }
        }
        $porCategoria = array_filter($porCategoria, fn ($v) => $v > 0);
        arsort($porCategoria);
        arsort($fuentes);

        $ingresos = array_sum($fuentes);
        $gastos = array_sum($porCategoria);
        $ahorro = $ingresos - $gastos;

        $nodos = [];
        $enlaces = [];
        foreach ($fuentes as $fuente => $v) {
            $nodos[] = ['nombre' => $fuente];
            $enlaces[] = ['origen' => $fuente, 'destino' => 'Ingresos', 'valor' => $v];
        }
        if ($ahorro < 0) {
            $nodos[] = ['nombre' => 'Déficit'];
            $enlaces[] = ['origen' => 'Déficit', 'destino' => 'Ingresos', 'valor' => -$ahorro];
        }
        if ($enlaces !== [] || $porCategoria !== []) {
            $nodos[] = ['nombre' => 'Ingresos'];
        }
        foreach ($porCategoria as $etiqueta => $v) {
            $nodos[] = ['nombre' => $etiqueta];
            $enlaces[] = ['origen' => 'Ingresos', 'destino' => $etiqueta, 'valor' => $v];
        }
        if ($ahorro > 0) {
            $nodos[] = ['nombre' => 'Ahorro'];
            $enlaces[] = ['origen' => 'Ingresos', 'destino' => 'Ahorro', 'valor' => $ahorro];
        }

        return ['nodos' => $nodos, 'enlaces' => $enlaces, 'ingresos' => $ingresos, 'gastos' => $gastos, 'ahorro' => $ahorro];
    }
}
