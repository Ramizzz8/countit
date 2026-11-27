<?php

namespace App\Http\Controllers;

use App\Finanzas\DetectarAvisos;
use App\Finanzas\Saldos;
use App\Importar\AdivinarColumnas;
use App\Importar\Correspondencia;
use App\Importar\ImportarMovimientos;
use App\Importar\LectorExtracto;
use App\Models\Importacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

/**
 * Importar un extracto en tres pasos: subir, revisar las columnas y confirmar.
 * El archivo no se guarda: se lee al subirlo y sus filas esperan cifradas 30 minutos a que se confirmen.
 */
class ImportarController extends Controller
{
    private const MINUTOS = 30;

    public function index(Request $request, Saldos $saldos): Response
    {
        $u = $request->user();
        $cuentas = $u->cuentas()->orderBy('id')->get(['id', 'nombre', 'tipo']);
        $resultado = null;
        if ($request->filled('importacion')) {
            $imp = Importacion::whereIn('cuenta_id', $cuentas->pluck('id'))->find($request->integer('importacion'));
            $resultado = $imp ? [
                'cuenta' => $imp->cuenta->nombre,
                'archivo' => $imp->archivo,
                'nuevos' => $imp->nuevos,
                'repetidos' => $imp->repetidos,
                'errores' => $imp->errores_detalle ?? [],
                'huecos' => $saldos->huecos($imp->cuenta),
            ] : null;
        }

        return Inertia::render('importar', [
            'cuentas' => $cuentas,
            'vista' => $this->vista($request),
            'resultado' => $resultado,
            'ultimas' => Importacion::whereIn('cuenta_id', $cuentas->pluck('id'))->with('cuenta:id,nombre')->latest('id')->limit(8)->get()
                ->map(fn (Importacion $i) => ['id' => $i->id, 'cuenta' => $i->cuenta->nombre, 'archivo' => $i->archivo, 'nuevos' => $i->nuevos, 'repetidos' => $i->repetidos, 'errores' => $i->errores, 'fecha' => $i->created_at->toDateString()]),
            'muestra' => config('countit.demo') ? '/extracto-de-muestra.csv' : null,
        ]);
    }

    public function vistaPrevia(Request $request, LectorExtracto $lector, AdivinarColumnas $adivinar): RedirectResponse
    {
        $u = $request->user();
        $datos = $request->validate([
            'cuenta_id' => ['required', 'integer', Rule::exists('cuentas', 'id')->where('user_id', $u->id)],
            'archivo' => ['required', 'file', 'max:5120', 'extensions:csv,txt,xlsx'],
        ], [
            'cuenta_id.exists' => 'Elige una de tus cuentas.',
            'archivo.max' => 'El archivo pesa más de 5 MB.',
            'archivo.extensions' => 'Sube el extracto en CSV o Excel (.xlsx).',
        ]);

        $archivo = $request->file('archivo');
        try {
            $filas = $lector->leer($archivo->getRealPath(), $archivo->getClientOriginalExtension());
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['archivo' => $e->getMessage()]);
        }
        // No se llama a store(): PHP borra el archivo temporal de la subida al terminar la petición.

        // Si ya importó de este banco, se usan las columnas que confirmó entonces.
        $plantillas = $u->plantillasImportacion()->get()->keyBy('firma');
        $m = null;
        foreach (array_slice($filas, 0, 30, true) as $i => $fila) {
            if ($p = $plantillas->get($adivinar->firma($fila))) {
                $m = Correspondencia::fromArray([...$p->columnas, 'filaCabecera' => $i]);
                break;
            }
        }

        $clave = (string) Str::uuid();
        Cache::put("importar:{$clave}", Crypt::encryptString(json_encode([
            'user_id' => $u->id,
            'cuenta_id' => (int) $datos['cuenta_id'],
            'archivo' => $archivo->getClientOriginalName(),
            'filas' => $filas,
            'correspondencia' => ($m ?? $adivinar->adivinar($filas))->toArray(),
            'recordada' => $m !== null,
        ])), now()->addMinutes(self::MINUTOS));
        $request->session()->put('importar.clave', $clave);

        return redirect('/importar');
    }

    public function confirmar(Request $request, ImportarMovimientos $importar, AdivinarColumnas $adivinar): RedirectResponse
    {
        $request->validate(['clave' => ['required', 'string'], 'columnas' => ['required', 'array']]);
        $u = $request->user();
        $datos = $this->pendiente($request->string('clave'), $u->id);
        if (! $datos) {
            throw ValidationException::withMessages(['clave' => 'La vista previa ha caducado. Vuelve a subir el archivo.']);
        }
        $m = Correspondencia::fromArray($request->input('columnas'));
        if (! $m->completa()) {
            throw ValidationException::withMessages(['columnas' => 'Indica qué columna es la fecha, el concepto y el importe.']);
        }

        $cuenta = $u->cuentas()->findOrFail($datos['cuenta_id']);
        $imp = $importar->ejecutar($cuenta, $datos['filas'], $m, $datos['archivo']);

        $u->plantillasImportacion()->updateOrCreate(
            ['firma' => $adivinar->firma($datos['filas'][$m->filaCabecera] ?? [])],
            ['columnas' => $m->toArray(), 'filas_saltar' => $m->filaCabecera],
        );
        app(DetectarAvisos::class)->para($u);
        Cache::forget("importar:{$request->string('clave')}");
        $request->session()->forget('importar.clave');

        return redirect("/importar?importacion={$imp->id}")->with('exito', "{$imp->nuevos} movimientos nuevos importados.");
    }

    public function cancelar(Request $request): RedirectResponse
    {
        if ($clave = $request->session()->pull('importar.clave')) {
            Cache::forget("importar:{$clave}");
        }

        return redirect('/importar');
    }

    /** @return array<string, mixed>|null */
    private function vista(Request $request): ?array
    {
        $clave = $request->session()->get('importar.clave');
        $datos = $clave ? $this->pendiente($clave, $request->user()->id) : null;
        if (! $datos) {
            return null;
        }
        $m = $datos['correspondencia'];
        $datosFilas = array_values(array_filter(
            array_slice($datos['filas'], $m['filaCabecera'] + 1),
            fn ($f) => implode('', $f) !== '',
        ));

        return [
            'clave' => $clave,
            'cuenta' => $request->user()->cuentas()->find($datos['cuenta_id'])?->nombre,
            'archivo' => $datos['archivo'],
            'cabecera' => $datos['filas'][$m['filaCabecera']] ?? [],
            'filas' => array_slice($datosFilas, 0, 15),
            'total' => count($datosFilas),
            'columnas' => max(array_map('count', array_slice($datos['filas'], 0, 50)) ?: [0]),
            'correspondencia' => $m,
            'recordada' => $datos['recordada'],
        ];
    }

    /** @return array<string, mixed>|null */
    private function pendiente(string $clave, int $userId): ?array
    {
        $cifrado = Cache::get("importar:{$clave}");
        if (! $cifrado) {
            return null;
        }
        $datos = json_decode(Crypt::decryptString($cifrado), true);

        return $datos['user_id'] === $userId ? $datos : null;
    }
}
