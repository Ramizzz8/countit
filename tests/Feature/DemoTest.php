<?php

use App\Demo\CrearCuentaDemo;
use App\Demo\GenerarAnoDemo;
use App\Demo\LimpiarCuentasDemo;
use App\Finanzas\Categoria;
use App\Finanzas\Saldos;
use App\Importar\AdivinarColumnas;
use App\Importar\ImportarMovimientos;
use App\Importar\LectorExtracto;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\ReglasSeeder;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    $this->seed(ReglasSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00'));
});

it('el año de ejemplo es siempre el mismo', function () {
    $g = new GenerarAnoDemo;

    expect($g->movimientos(CarbonImmutable::parse('2026-11-27')))->toBe($g->movimientos(CarbonImmutable::parse('2026-11-27')));
});

it('el año de ejemplo cuadra y la cuenta nómina nunca queda en negativo', function () {
    $movs = (new GenerarAnoDemo)->movimientos(CarbonImmutable::parse('2026-11-27'));

    foreach ($movs as $cuenta => $lista) {
        $final = GenerarAnoDemo::SALDO_INICIAL[$cuenta] + array_sum(array_column($lista, 'importe'));
        expect(end($lista)['saldo'])->toBe($final);
    }
    expect(min(array_column($movs['corriente'], 'saldo')))->toBeGreaterThan(0)
        ->and($movs['corriente'][0]['fecha'])->toBeGreaterThanOrEqual('2025-11-28')
        ->and(end($movs['corriente'])['fecha'])->toBeLessThanOrEqual('2026-11-27')
        ->and(count($movs['corriente']) + count($movs['tarjeta']))->toBeGreaterThan(300);
});

it('el resumen mensual de la landing tiene 12 meses con gasto', function () {
    $r = (new GenerarAnoDemo)->resumenMensual(CarbonImmutable::parse('2026-11-27'));

    expect($r)->toHaveCount(12)
        ->and(collect($r)->every(fn ($m) => $m['gasto'] > 50000))->toBeTrue();
});

it('cada visitante recibe su copia y vuelve a la suya', function () {
    $this->post('/demo/entrar')->assertRedirect('/resumen');
    $primera = auth()->user();
    $this->post('/demo/entrar')->assertRedirect('/resumen');
    expect(auth()->id())->toBe($primera->id);

    auth()->logout();
    $this->flushSession();
    $this->post('/demo/entrar');
    $segunda = auth()->user();

    expect($segunda->id)->not->toBe($primera->id)
        ->and($segunda->es_demo)->toBeTrue()
        ->and($segunda->movimientos()->count())->toBe($primera->movimientos()->count())
        ->and($segunda->cuentas()->count())->toBe(3);
});

it('más del 90 % de los movimientos de ejemplo salen categorizados y los saldos cuadran', function () {
    $u = app(CrearCuentaDemo::class)->ejecutar('127.0.0.1');
    $total = $u->movimientos()->count();
    $sin = $u->movimientos()->where('categoria', Categoria::SinCategoria->value)->count();
    $nomina = $u->cuentas()->where('tipo', 'corriente')->first();
    $movs = (new GenerarAnoDemo)->movimientos(CarbonImmutable::today());

    expect($sin / $total)->toBeLessThan(0.1)
        ->and(app(Saldos::class)->actual($nomina))->toBe(end($movs['corriente'])['saldo'])
        ->and(app(Saldos::class)->huecos($nomina))->toBe([]);
});

it('limita a 5 cuentas de ejemplo por hora por IP', function () {
    RateLimiter::clear('demo:127.0.0.1');
    foreach (range(1, 5) as $i) {
        $this->flushSession();
        $this->post('/demo/entrar')->assertRedirect('/resumen');
        auth()->logout();
    }
    $this->flushSession();

    $this->post('/demo/entrar')->assertSessionHasErrors('demo');
});

it('borra las caducadas y respeta el tope', function () {
    $viva = User::factory()->create(['es_demo' => true, 'caduca_en' => now()->addHour()]);
    User::factory()->create(['es_demo' => true, 'caduca_en' => now()->subMinute()]);
    User::factory()->count(3)->create(['es_demo' => true, 'caduca_en' => now()->addHours(5)]);
    $real = User::factory()->create();

    expect(app(LimpiarCuentasDemo::class)->ejecutar(3))->toBe(2)
        ->and(User::find($viva->id))->toBeNull()
        ->and(User::find($real->id))->not->toBeNull()
        ->and(User::where('es_demo', true)->count())->toBe(3);
});

it('la demo no cambia email ni contraseña', function () {
    $u = app(CrearCuentaDemo::class)->ejecutar('127.0.0.1');

    $this->actingAs($u)->patch('/settings/profile', ['name' => 'X', 'email' => 'otra@example.com'])->assertSessionHasErrors('demo');
    expect($u->fresh()->email)->not->toBe('otra@example.com');
});

it('el extracto de muestra se puede importar sin duplicar', function () {
    $this->post('/demo/entrar');
    $u = auth()->user();
    $nomina = $u->cuentas()->where('tipo', 'corriente')->first();

    $csv = $this->get('/extracto-de-muestra.csv')->assertOk()->streamedContent();
    $ruta = tempnam(sys_get_temp_dir(), 'muestra');
    file_put_contents($ruta, $csv);
    $filas = (new LectorExtracto)->leer($ruta, 'csv');
    $imp = app(ImportarMovimientos::class)->ejecutar($nomina, $filas, (new AdivinarColumnas)->adivinar($filas), 'muestra.csv');
    unlink($ruta);

    expect($imp->nuevos)->toBe(0)->and($imp->repetidos)->toBeGreaterThan(20)->and($imp->errores)->toBe(0);
});

it('sin modo demo no existe', function () {
    config(['countit.demo' => false]);

    $this->post('/demo/entrar')->assertNotFound();
});
