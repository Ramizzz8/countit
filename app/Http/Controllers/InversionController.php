<?php

namespace App\Http\Controllers;

use App\Finanzas\ValorarInversiones;
use App\Importar\LeerValores;
use App\Models\Instrumento;
use App\Models\Posicion;
use App\Models\Sincronizacion;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Ahorros e inversiones: posiciones del catálogo valoradas con precios de mercado y cambio del BCE. */
class InversionController extends Controller
{
    public function index(Request $request, ValorarInversiones $valorar): Response
    {
        $u = $request->user();
        $posiciones = $valorar->posiciones($u);
        $conValor = array_filter($posiciones, fn ($p) => $p['valor'] !== null);
        $elegido = $request->integer('instrumento') ?: ($posiciones[0]['instrumento_id'] ?? Instrumento::orderBy('id')->value('id'));

        return Inertia::render('inversiones', [
            'posiciones' => $posiciones,
            'total' => [
                'valor' => array_sum(array_column($conValor, 'valor')),
                'coste' => array_sum(array_column($conValor, 'coste')),
            ],
            'catalogo' => Instrumento::orderBy('tipo')->orderBy('nombre')->get(['id', 'simbolo', 'nombre', 'divisa', 'tipo']),
            'elegido' => $elegido,
            'velas' => $elegido ? $this->datosVelas(Instrumento::find($elegido)) : null,
            'actualizado' => Sincronizacion::where('fuente', 'precios')->where('filas', '>', 0)->latest('id')->value('created_at')?->toDateString(),
        ]);
    }

    public function velas(Instrumento $instrumento): JsonResponse
    {
        return response()->json($this->datosVelas($instrumento));
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->posiciones()->create($this->validar($request));

        return back()->with('exito', 'Posición añadida.');
    }

    public function destroy(Posicion $posicion): RedirectResponse
    {
        $posicion->delete();

        return back()->with('exito', 'Posición borrada.');
    }

    /** @return array{instrumento: array<string, mixed>, velas: list<array<string, mixed>>}|null */
    private function datosVelas(?Instrumento $i): ?array
    {
        if (! $i) {
            return null;
        }

        return [
            'instrumento' => $i->only(['id', 'simbolo', 'nombre', 'divisa']),
            'velas' => $i->precios()->where('fecha', '>=', CarbonImmutable::today()->subYear()->toDateString())->orderBy('fecha')
                ->get(['fecha', 'apertura', 'maximo', 'minimo', 'cierre'])
                ->map(fn ($p) => ['fecha' => $p->fecha->toDateString(), 'apertura' => $p->apertura, 'maximo' => $p->maximo, 'minimo' => $p->minimo, 'cierre' => $p->cierre])
                ->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        $d = $request->validate([
            'instrumento_id' => ['required', 'integer', 'exists:instrumentos,id'],
            'participaciones' => ['required', 'string', 'max:20'],
            'precio_medio' => ['required', 'string', 'max:20'],
            'fecha_compra' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ]);
        $numero = fn (string $v) => str_contains($v, ',') ? (float) str_replace(['.', ','], ['', '.'], $v) : (float) $v;
        $participaciones = $numero($d['participaciones']);
        $precio = LeerValores::importe($d['precio_medio']) !== null ? $numero($d['precio_medio']) : null;
        if ($participaciones <= 0) {
            throw ValidationException::withMessages(['participaciones' => 'Escribe cuántas participaciones o acciones tienes.']);
        }
        if (! $precio || $precio <= 0) {
            throw ValidationException::withMessages(['precio_medio' => 'Escribe el precio medio de compra.']);
        }

        return ['instrumento_id' => $d['instrumento_id'], 'participaciones' => $participaciones, 'precio_medio' => $precio, 'fecha_compra' => $d['fecha_compra']];
    }
}
