<?php

namespace App\Http\Controllers;

use App\Finanzas\CuotaHipoteca;
use App\Finanzas\DetectarAvisos;
use App\Importar\LeerValores;
use App\Models\Euribor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Hipoteca variable: cuánto cambia la cuota con el último Euríbor. */
class HipotecaController extends Controller
{
    public function show(Request $request, CuotaHipoteca $cuota): Response
    {
        $h = $request->user()->hipoteca;

        return Inertia::render('hipoteca', [
            'hipoteca' => $h?->only(['capital_pendiente_centimos', 'valor_vivienda_centimos', 'anos_restantes', 'diferencial', 'mes_revision']),
            'comparacion' => $h ? $cuota->comparar($h) : null,
            'euribor' => Euribor::orderBy('periodo')->get()->map(fn ($e) => ['mes' => $e->periodo->format('Y-m'), 'valor' => $e->valor]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $d = $request->validate([
            'capital_pendiente' => ['required', 'string', 'max:20'],
            'valor_vivienda' => ['nullable', 'string', 'max:20'],
            'anos_restantes' => ['required', 'integer', 'min:1', 'max:40'],
            'diferencial' => ['required', 'string', 'max:8'],
            'mes_revision' => ['required', 'integer', 'min:1', 'max:12'],
        ]);
        $capital = LeerValores::importe($d['capital_pendiente']);
        if (! preg_match('/^\d+([.,]\d+)?$/', trim($d['diferencial']))) {
            throw ValidationException::withMessages(['diferencial' => 'Escribe el diferencial en puntos, por ejemplo 0,79.']);
        }
        $diferencial = (float) str_replace(',', '.', trim($d['diferencial']));
        $vivienda = filled($d['valor_vivienda'] ?? null) ? LeerValores::importe($d['valor_vivienda']) : null;
        if (filled($d['valor_vivienda'] ?? null) && ($vivienda === null || $vivienda < 0)) {
            throw ValidationException::withMessages(['valor_vivienda' => 'Escribe el valor en euros, por ejemplo 230.000.']);
        }
        if ($capital === null || $capital <= 0) {
            throw ValidationException::withMessages(['capital_pendiente' => 'Escribe el capital que te queda por pagar.']);
        }
        if ($diferencial < 0 || $diferencial > 5) {
            throw ValidationException::withMessages(['diferencial' => 'El diferencial suele estar entre 0 y 2 puntos.']);
        }

        $request->user()->hipoteca()->updateOrCreate([], [
            'capital_pendiente_centimos' => $capital,
            'valor_vivienda_centimos' => $vivienda,
            'anos_restantes' => $d['anos_restantes'],
            'diferencial' => $diferencial,
            'mes_revision' => $d['mes_revision'],
        ]);

        return back()->with('exito', 'Hipoteca guardada.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->hipoteca()->delete();
        app(DetectarAvisos::class)->para($request->user()->fresh());

        return back()->with('exito', 'Hipoteca borrada.');
    }
}
