<?php

namespace App\Http\Controllers;

use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Models\Movimiento;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Movimientos: cambiar categoría o nota. (La lista, filtros y exportación llegan con la página de movimientos.) */
class MovimientoController extends Controller
{
    public function update(Request $request, Movimiento $movimiento): RedirectResponse
    {
        $datos = $request->validate([
            'categoria' => ['sometimes', Rule::enum(Categoria::class)],
            'nota' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $cambiaCategoria = isset($datos['categoria']) && $datos['categoria'] !== $movimiento->categoria->value;
        if (isset($datos['categoria'])) {
            $datos['categoria_por'] = 'persona';
        }
        $movimiento->update($datos);

        $respuesta = back()->with('exito', 'Movimiento guardado.');
        if ($cambiaCategoria && ($sugerencia = $this->sugerencia($request, $movimiento))) {
            $respuesta->with('sugerencia', $sugerencia);
        }

        return $respuesta;
    }

    /**
     * Si hay más movimientos del mismo comercio, se propone crear la regla y aplicarla.
     *
     * @return array{texto: string, categoria: string, cuantos: int}|null
     */
    private function sugerencia(Request $request, Movimiento $m): ?array
    {
        $texto = Categorizador::comercio($m->concepto_normalizado);
        if ($texto === '') {
            return null;
        }
        $cuantos = $request->user()->movimientos()
            ->where('movimientos.id', '!=', $m->id)
            ->where('categoria_por', '!=', 'persona')
            ->where('categoria', '!=', $m->categoria->value)
            ->where('concepto_normalizado', 'like', "%{$texto}%")
            ->pluck('concepto_normalizado')
            ->filter(fn ($c) => Categorizador::casa($texto, $c))
            ->count();

        return $cuantos > 0 ? ['texto' => $texto, 'categoria' => $m->categoria->value, 'cuantos' => $cuantos] : null;
    }
}
