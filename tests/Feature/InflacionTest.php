<?php

use App\Finanzas\Categoria;
use App\Finanzas\InflacionPersonal;
use App\Mercado\ClienteIne;
use App\Mercado\SincronizarIpc;
use App\Models\Cuenta;
use App\Models\IndiceIpc;
use App\Models\Movimiento;
use App\Models\Sincronizacion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

function ipc(string $grupo, string $periodo, float $variacion): void
{
    IndiceIpc::create(['grupo' => $grupo, 'periodo' => $periodo, 'indice' => 100, 'variacion_anual' => $variacion]);
}

function gastoEn(Cuenta $c, Categoria $cat, float $euros, string $fecha): void
{
    Movimiento::factory()->for($c)->de('X', -$euros, $cat, $fecha)->create();
}

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00')));

it('calcula tu inflación con los índices del INE', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    foreach (['2026-08-10', '2026-09-10', '2026-10-10'] as $f) {
        gastoEn($c, Categoria::Alimentacion, 200, $f);
        gastoEn($c, Categoria::Transporte, 400 / 3, $f);
    }
    ipc('general', '2026-10-01', 3.0);
    ipc('01', '2026-10-01', 5.0);
    ipc('07', '2026-10-01', -2.0);
    ipc('general', '2026-11-01', 4.1); // avance sin grupos: no cuenta como mes con dato

    $r = app(InflacionPersonal::class)->para($u);

    expect($r['mes'])->toBe('2026-10')
        ->and($r['tuya'])->toBe(2.2)
        ->and($r['oficial'])->toBe(3.0)
        ->and(array_column($r['aportes'], 'categoria'))->toBe(['Alimentación y súper', 'Transporte'])
        ->and($r['aportes'][0])->toMatchArray(['peso' => 60.0, 'variacion' => 5.0, 'aporte' => 3.0])
        ->and($r['fuente'])->toBe('INE');
});

it('con menos de 3 meses de movimientos no da cifra', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    gastoEn($c, Categoria::Alimentacion, 50, '2026-10-10');
    ipc('general', '2026-10-01', 3.0);
    ipc('01', '2026-10-01', 5.0);

    expect(app(InflacionPersonal::class)->para($u))->toBeNull();
    $this->actingAs($u)->get('/inflacion')->assertInertia(fn ($p) => $p->component('inflacion')->where('inflacion', null)->where('motivo', 'pocos_meses'));
});

it('lee la respuesta del INE', function () {
    Http::fake(['servicios.ine.es/*' => Http::response(file_get_contents(base_path('tests/fixtures/ine.json')))]);

    $filas = collect(app(ClienteIne::class)->indices());

    expect($filas->where('grupo', 'general')->firstWhere('periodo', '2026-10-01')['variacion_anual'])->toBe(4.9)
        ->and($filas->where('grupo', '01')->firstWhere('periodo', '2026-10-01')['variacion_anual'])->toBe(2.4)
        ->and($filas->where('grupo', '13')->isNotEmpty())->toBeTrue()
        ->and($filas->pluck('grupo')->unique()->count())->toBe(14);
});

it('sincroniza y, si el INE falla, no borra nada', function () {
    Http::fake(['servicios.ine.es/*' => Http::sequence()
        ->push(file_get_contents(base_path('tests/fixtures/ine.json')))
        ->push('error', 500)
        ->push('<html>mantenimiento</html>')]);

    expect(app(SincronizarIpc::class)->ejecutar()->estado)->toBe('ok');
    $antes = IndiceIpc::count();

    expect(app(SincronizarIpc::class)->ejecutar()->estado)->toBe('error')
        ->and(app(SincronizarIpc::class)->ejecutar()->estado)->toBe('error')
        ->and(IndiceIpc::count())->toBe($antes)
        ->and($antes)->toBeGreaterThan(100)
        ->and(Sincronizacion::where('fuente', 'ine')->where('estado', 'error')->count())->toBe(2);
});

it('la página dice que es una estimación y la fecha del dato', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    foreach (['2026-08-10', '2026-09-10', '2026-10-10'] as $f) {
        gastoEn($c, Categoria::Alimentacion, 100, $f);
    }
    ipc('general', '2026-10-01', 3.0);
    ipc('01', '2026-10-01', 5.0);

    $this->actingAs($u)->get('/inflacion')->assertOk()->assertInertia(fn ($p) => $p->component('inflacion')
        ->where('inflacion.tuya', fn ($v) => (float) $v === 5.0)->where('inflacion.mes', '2026-10')->where('inflacion.fuente', 'INE'));
});
