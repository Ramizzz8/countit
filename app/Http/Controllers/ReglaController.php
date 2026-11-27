<?php

namespace App\Http\Controllers;

use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Importar\LeerValores;
use App\Models\Regla;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Las reglas propias («si el concepto contiene X → categoría Y»). Las de partida se ven pero no se tocan. */
class ReglaController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('reglas', [
            'reglas' => $request->user()->reglas()->orderByDesc('prioridad')->get()
                ->map(fn (Regla $r) => ['id' => $r->id, 'texto' => $r->texto, 'categoria' => $r->categoria->value]),
            'partida' => Regla::whereNull('user_id')->orderBy('categoria')->orderBy('texto')->get()
                ->groupBy(fn (Regla $r) => $r->categoria->value)->map(fn ($rs) => $rs->pluck('texto')),
            'categorias' => Categoria::opciones(),
        ]);
    }

    public function store(Request $request, Categorizador $categorizador): RedirectResponse
    {
        $u = $request->user();
        $datos = $this->validar($request);
        $texto = LeerValores::normalizar($datos['texto']);
        if (mb_strlen($texto) < 2) {
            return back()->withErrors(['texto' => 'Escribe al menos dos letras del comercio.']);
        }

        $u->reglas()->updateOrCreate(
            ['texto' => $texto],
            ['categoria' => $datos['categoria'], 'prioridad' => (int) $u->reglas()->max('prioridad') + 1],
        );

        $aplicados = 0;
        if ($request->boolean('aplicar')) {
            $u->movimientos()->where('categoria_por', '!=', 'persona')->where('concepto_normalizado', 'like', "%{$texto}%")
                ->select('movimientos.*')->get()
                ->filter(fn ($m) => Categorizador::casa($texto, $m->concepto_normalizado))
                ->each(function ($m) use ($datos, &$aplicados) {
                    $m->update(['categoria' => $datos['categoria'], 'categoria_por' => 'regla']);
                    $aplicados++;
                });
        }
        $categorizador->olvidar($u);
        $etiqueta = Categoria::from($datos['categoria'])->etiqueta();

        return back()->with('exito', $aplicados ? "Regla creada y aplicada a {$aplicados} movimientos." : "Regla creada: «{$texto}» → {$etiqueta}.");
    }

    public function update(Request $request, Regla $regla, Categorizador $categorizador): RedirectResponse
    {
        $regla->update(['categoria' => $this->validar($request, false)['categoria']]);
        $categorizador->recategorizar($request->user());

        return back()->with('exito', 'Regla guardada y aplicada.');
    }

    public function destroy(Request $request, Regla $regla, Categorizador $categorizador): RedirectResponse
    {
        $regla->delete();
        $categorizador->recategorizar($request->user());

        return back()->with('exito', 'Regla borrada.');
    }

    /** @return array{texto?: string, categoria: string} */
    private function validar(Request $request, bool $conTexto = true): array
    {
        return $request->validate([
            'texto' => [$conTexto ? 'required' : 'nullable', 'string', 'max:60'],
            'categoria' => ['required', Rule::enum(Categoria::class)],
        ]);
    }
}
