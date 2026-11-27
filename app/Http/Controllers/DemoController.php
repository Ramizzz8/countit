<?php

namespace App\Http\Controllers;

use App\Demo\CrearCuentaDemo;
use App\Demo\GenerarAnoDemo;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DemoController extends Controller
{
    private const POR_HORA = 5;

    /** «Probar la cuenta de ejemplo»: entra en tu copia temporal o crea una nueva. */
    public function entrar(Request $request, CrearCuentaDemo $crear): RedirectResponse
    {
        abort_unless(config('countit.demo'), 404);

        $suya = User::where('es_demo', true)->where('caduca_en', '>', now())->find($request->session()->get('demo_user_id'));
        if ($suya === null) {
            $clave = 'demo:'.$request->ip();
            if (RateLimiter::tooManyAttempts($clave, self::POR_HORA)) {
                return back()->withErrors(['demo' => 'Has creado varias cuentas de ejemplo seguidas. Espera un rato y vuelve a probar.']);
            }
            RateLimiter::hit($clave, 3600);
            $suya = $crear->ejecutar($request->ip());
        }

        Auth::login($suya);
        $request->session()->regenerate();
        $request->session()->put('demo_user_id', $suya->id);

        return redirect('/resumen');
    }

    /**
     * Los dos últimos meses de la cuenta nómina de ejemplo, como lo daría un banco, para probar la importación.
     * Para una cuenta de ejemplo se genera con su misma fecha de creación, así coincide con lo que ya tiene.
     */
    public function extractoMuestra(Request $request, GenerarAnoDemo $generar): StreamedResponse
    {
        abort_unless(config('countit.demo'), 404);
        $u = $request->user();
        $hasta = $u?->es_demo ? CarbonImmutable::parse($u->created_at)->startOfDay() : CarbonImmutable::today();
        $desde = $hasta->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $movs = array_values(array_filter($generar->movimientos($hasta)['corriente'], fn ($m) => $m['fecha'] >= $desde));

        return response()->streamDownload(function () use ($movs) {
            echo "Movimientos de la cuenta;ES** **** **** **** 4821\n;\n";
            foreach (CrearCuentaDemo::filas($movs) as $fila) {
                echo implode(';', $fila)."\n";
            }
        }, 'extracto-de-muestra.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
