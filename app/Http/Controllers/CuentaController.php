<?php

namespace App\Http\Controllers;

use App\Finanzas\DetectarAvisos;
use App\Finanzas\Saldos;
use App\Models\Cuenta;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Las cuentas de la persona: corriente, ahorro y tarjeta. Nunca el IBAN completo. */
class CuentaController extends Controller
{
    public function index(Request $request, Saldos $saldos): Response
    {
        $cuentas = $request->user()->cuentas()->withCount('movimientos')->orderBy('id')->get()
            ->map(fn (Cuenta $c) => [
                'id' => $c->id,
                'nombre' => $c->nombre,
                'tipo' => $c->tipo,
                'banco' => $c->banco,
                'ultimos4' => $c->ultimos4,
                'movimientos' => $c->movimientos_count,
                'saldo' => $saldos->actual($c),
            ]);

        return Inertia::render('cuentas', ['cuentas' => $cuentas]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->user()->cuentas()->create($this->validar($request));

        return back()->with('exito', 'Cuenta creada.');
    }

    public function update(Request $request, Cuenta $cuenta): RedirectResponse
    {
        $cuenta->update($this->validar($request));

        return back()->with('exito', 'Cuenta guardada.');
    }

    public function destroy(Cuenta $cuenta): RedirectResponse
    {
        $u = $cuenta->user;
        $cuenta->delete();
        app(DetectarAvisos::class)->para($u);

        return back()->with('exito', 'Cuenta borrada con todos sus movimientos.');
    }

    /** @return array<string, mixed> */
    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'tipo' => ['required', 'in:corriente,ahorro,tarjeta'],
            'banco' => ['nullable', 'string', 'max:60'],
            'ultimos4' => ['nullable', 'regex:/^\d{4}$/'],
        ], ['ultimos4.regex' => 'Escribe solo los 4 últimos dígitos, sin letras.']);
    }
}
