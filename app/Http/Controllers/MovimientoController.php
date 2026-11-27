<?php

namespace App\Http\Controllers;

use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Finanzas\DetectarAvisos;
use App\Importar\LeerValores;
use App\Models\Movimiento;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Movimientos: buscar, filtrar, exportar, crear sueltos y corregir su categoría. */
class MovimientoController extends Controller
{
    public function index(Request $request): Response
    {
        $u = $request->user();
        $movimientos = $this->filtrados($u, $request)->with('cuenta:id,nombre')
            ->orderByDesc('fecha')->orderByDesc('movimientos.id')
            ->paginate(50)->withQueryString()
            ->through(fn (Movimiento $m) => [
                'id' => $m->id,
                'fecha' => $m->fecha->toDateString(),
                'cuenta' => $m->cuenta->nombre,
                'concepto' => $m->concepto,
                'categoria' => $m->categoria->value,
                'categoria_por' => $m->categoria_por,
                'importe' => $m->importe_centimos,
                'nota' => $m->nota,
            ]);

        return Inertia::render('movimientos', [
            'vacio' => ! $u->movimientos()->exists(),
            'movimientos' => $movimientos,
            'filtros' => array_filter($request->only(['q', 'cuenta', 'categoria', 'desde', 'hasta', 'min', 'max']), 'is_string'),
            'cuentas' => $u->cuentas()->orderBy('id')->get(['id', 'nombre']),
            'categorias' => Categoria::opciones(),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $consulta = $this->filtrados($request->user(), $request)->with('cuenta:id,nombre')->orderBy('fecha')->orderBy('movimientos.id');

        return response()->streamDownload(function () use ($consulta) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fwrite($salida, "Fecha;Cuenta;Concepto;Categoría;Importe\n");
            $consulta->chunk(1000, function ($movs) use ($salida) {
                foreach ($movs as $m) {
                    fwrite($salida, implode(';', [
                        $m->fecha->format('d/m/Y'),
                        self::csv($m->cuenta->nombre),
                        self::csv($m->concepto),
                        $m->categoria->etiqueta(),
                        number_format($m->importe_centimos / 100, 2, ',', ''),
                    ])."\n");
                }
            });
            fclose($salida);
        }, 'movimientos-countit-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request): RedirectResponse
    {
        $u = $request->user();
        $datos = $request->validate([
            'cuenta_id' => ['required', 'integer', Rule::exists('cuentas', 'id')->where('user_id', $u->id)],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'concepto' => ['required', 'string', 'max:255'],
            'importe' => ['required', 'string', 'max:20'],
            'categoria' => ['nullable', Rule::enum(Categoria::class)],
        ], ['cuenta_id.exists' => 'Elige una de tus cuentas.']);
        $importe = LeerValores::importe($datos['importe']);
        if ($importe === null || $importe === 0) {
            throw ValidationException::withMessages(['importe' => 'Escribe un importe, en negativo si es un gasto (-12,50).']);
        }

        $normalizado = LeerValores::normalizar($datos['concepto']);
        $categoria = isset($datos['categoria']) ? Categoria::from($datos['categoria']) : app(Categorizador::class)->categorizar($u, $normalizado);
        Movimiento::create([
            'cuenta_id' => $datos['cuenta_id'],
            'fecha' => $datos['fecha'],
            'concepto' => $datos['concepto'],
            'concepto_normalizado' => $normalizado,
            'importe_centimos' => $importe,
            'categoria' => $categoria ?? Categoria::SinCategoria,
            'categoria_por' => isset($datos['categoria']) ? 'persona' : ($categoria ? 'regla' : 'ninguna'),
            'huella' => hash('sha256', 'manual|'.Str::uuid()),
        ]);

        return back()->with('exito', 'Movimiento añadido.');
    }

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

    public function destroy(Movimiento $movimiento): RedirectResponse
    {
        $movimiento->delete();
        app(DetectarAvisos::class)->para(request()->user());

        return back()->with('exito', 'Movimiento borrado.');
    }

    private function filtrados(User $u, Request $r): Builder
    {
        $q = Movimiento::query()->select('movimientos.*')->whereIn('cuenta_id', $u->cuentas()->select('id'));
        if ($texto = trim(self::texto($r, 'q'))) {
            // Los comodines se buscan como texto, y la versión normalizada solo si queda algo de ella.
            $como = fn (string $t) => '%'.strtr($t, ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
            $normalizado = LeerValores::normalizar($texto);
            $q->where(function ($w) use ($como, $texto, $normalizado) {
                $w->whereRaw("concepto like ? escape '!'", [$como($texto)]);
                if ($normalizado !== '') {
                    $w->orWhere('concepto_normalizado', 'like', '%'.$normalizado.'%');
                }
            });
        }
        if ($cuenta = self::texto($r, 'cuenta')) {
            $q->where('cuenta_id', (int) $cuenta);
        }
        if ($categoria = self::texto($r, 'categoria')) {
            $q->where('categoria', $categoria);
        }
        foreach (['desde' => '>=', 'hasta' => '<='] as $campo => $op) {
            $f = self::texto($r, $campo);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) {
                $q->where('fecha', $op, $f);
            }
        }
        // Mínimo y máximo se refieren a lo gastado (en euros, en positivo).
        if (($min = LeerValores::importe(self::texto($r, 'min'))) !== null) {
            $q->where('importe_centimos', '<=', -abs($min));
        }
        if (($max = LeerValores::importe(self::texto($r, 'max'))) !== null) {
            $q->where('importe_centimos', '<', 0)->where('importe_centimos', '>=', -abs($max));
        }

        return $q;
    }

    /** Un parámetro de la URL como texto (si llega una lista, se ignora). */
    private static function texto(Request $r, string $clave): string
    {
        $v = $r->query($clave);

        return is_string($v) ? $v : '';
    }

    /** Celda de texto: entrecomillada si hace falta y sin que una hoja de cálculo la tome por fórmula. */
    private static function csv(string $texto): string
    {
        if ($texto !== '' && str_contains("=+-@\t\r", $texto[0])) {
            $texto = "'".$texto;
        }

        return strpbrk($texto, ";\"\n\r") !== false ? '"'.str_replace('"', '""', $texto).'"' : $texto;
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
