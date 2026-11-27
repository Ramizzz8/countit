<?php

use App\Http\Controllers\CuentaController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

// Cada recurso solo existe para su dueña: los ids ajenos dan 404.
Route::bind('cuenta', fn (string $id) => auth()->user()?->cuentas()->findOrFail($id) ?? abort(404));

Route::middleware(['auth'])->group(function () {
    Route::inertia('resumen', 'dashboard')->name('dashboard');
    Route::resource('cuentas', CuentaController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['cuentas' => 'cuenta']);
});

require __DIR__.'/settings.php';
