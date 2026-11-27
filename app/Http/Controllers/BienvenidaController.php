<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tras registrarse: 1) crear la primera cuenta, 2) subir el primer extracto (o dejarlo para luego). */
class BienvenidaController extends Controller
{
    public function mostrar(Request $request): Response
    {
        return Inertia::render('bienvenida', [
            'paso' => $request->user()->cuentas()->exists() ? 2 : 1,
            'nombre' => $request->user()->name,
        ]);
    }

    public function terminar(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['bienvenida_en' => now()])->save();

        return redirect('/resumen');
    }
}
