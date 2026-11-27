<?php

namespace App\Http\Controllers;

use App\Models\Aviso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Avisos: suscripciones, subidas, gastos raros y revisión del Euríbor. */
class AvisoController extends Controller
{
    public function index(Request $request): Response
    {
        $avisos = $request->user()->avisos()->whereNull('descartado_en')->latest('updated_at')->latest('id')->get();

        return Inertia::render('avisos', [
            'avisos' => $avisos->where('tipo', '!=', 'suscripcion')->values()->map(fn (Aviso $a) => $a->only(['id', 'tipo', 'clave', 'titulo', 'detalle'])),
            'suscripciones' => $avisos->where('tipo', 'suscripcion')->sortByDesc(fn ($a) => $a->datos['al_mes'] ?? 0)->values()
                ->map(fn (Aviso $a) => ['id' => $a->id, 'clave' => $a->clave, ...$a->datos]),
        ]);
    }

    public function descartar(Aviso $aviso): RedirectResponse
    {
        $aviso->update(['descartado_en' => now()]);

        return back()->with('exito', 'Aviso descartado.');
    }
}
