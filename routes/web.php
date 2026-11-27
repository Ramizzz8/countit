<?php

use App\Http\Controllers\AvisoController;
use App\Http\Controllers\BienvenidaController;
use App\Http\Controllers\CuentaController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\GastosController;
use App\Http\Controllers\HipotecaController;
use App\Http\Controllers\ImportarController;
use App\Http\Controllers\InflacionController;
use App\Http\Controllers\InversionController;
use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\PortadaController;
use App\Http\Controllers\ReglaController;
use App\Http\Controllers\ResumenController;
use Illuminate\Support\Facades\Route;

Route::get('/', PortadaController::class)->name('home');

Route::inertia('privacidad', 'privacidad')->name('privacidad');
Route::post('demo/entrar', [DemoController::class, 'entrar'])->name('demo.entrar');
Route::get('extracto-de-muestra.csv', [DemoController::class, 'extractoMuestra'])->name('demo.extracto');

// Cada recurso solo existe para su dueña: los ids ajenos (y las reglas de partida) dan 404.
Route::bind('cuenta', fn (string $id) => auth()->user()?->cuentas()->findOrFail($id) ?? abort(404));
Route::bind('movimiento', fn (string $id) => auth()->user()?->movimientos()->select('movimientos.*')->findOrFail($id) ?? abort(404));
Route::bind('regla', fn (string $id) => auth()->user()?->reglas()->findOrFail($id) ?? abort(404));
Route::bind('aviso', fn (string $id) => auth()->user()?->avisos()->findOrFail($id) ?? abort(404));
Route::bind('posicion', fn (string $id) => auth()->user()?->posiciones()->findOrFail($id) ?? abort(404));

Route::middleware(['auth'])->group(function () {
    Route::get('resumen', ResumenController::class)->name('dashboard');
    Route::get('bienvenida', [BienvenidaController::class, 'mostrar'])->name('bienvenida');
    Route::post('bienvenida/terminar', [BienvenidaController::class, 'terminar'])->name('bienvenida.terminar');
    Route::resource('cuentas', CuentaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['cuentas' => 'cuenta']);

    Route::get('importar', [ImportarController::class, 'index'])->name('importar');
    Route::post('importar/vista-previa', [ImportarController::class, 'vistaPrevia'])->middleware('throttle:30,1')->name('importar.vista-previa');
    Route::post('importar/confirmar', [ImportarController::class, 'confirmar'])->name('importar.confirmar');
    Route::post('importar/cancelar', [ImportarController::class, 'cancelar'])->name('importar.cancelar');

    Route::get('movimientos/exportar', [MovimientoController::class, 'exportar'])->name('movimientos.exportar');
    Route::resource('movimientos', MovimientoController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::get('gastos', GastosController::class)->name('gastos');
    Route::get('inflacion', InflacionController::class)->name('inflacion');
    Route::get('inversiones', [InversionController::class, 'index'])->name('inversiones');
    Route::get('inversiones/{instrumento}/velas', [InversionController::class, 'velas'])->name('inversiones.velas');
    Route::post('posiciones', [InversionController::class, 'store'])->name('posiciones.store');
    Route::get('hipoteca', [HipotecaController::class, 'show'])->name('hipoteca');
    Route::put('hipoteca', [HipotecaController::class, 'update'])->name('hipoteca.update');
    Route::delete('hipoteca', [HipotecaController::class, 'destroy'])->name('hipoteca.destroy');
    Route::delete('posiciones/{posicion}', [InversionController::class, 'destroy'])->name('posiciones.destroy');
    Route::get('avisos', [AvisoController::class, 'index'])->name('avisos');
    Route::post('avisos/{aviso}/descartar', [AvisoController::class, 'descartar'])->name('avisos.descartar');
    Route::resource('reglas', ReglaController::class)->only(['index', 'store', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
