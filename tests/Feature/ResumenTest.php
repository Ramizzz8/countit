<?php

use App\Finanzas\Categoria;
use App\Finanzas\FlujoDinero;
use App\Finanzas\Patrimonio;
use App\Finanzas\Periodo;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;

function periodo(string $desde, string $hasta): Periodo
{
    return new Periodo(CarbonImmutable::parse($desde), CarbonImmutable::parse($hasta), 'personalizado');
}

it('el patrimonio suma cuentas y resta tarjetas', function () {
    $u = User::factory()->create();
    Cuenta::factory()->for($u)->create(['saldo_inicial_centimos' => 150000]);
    Cuenta::factory()->for($u)->ahorro()->create(['saldo_inicial_centimos' => 300000]);
    $tarjeta = Cuenta::factory()->for($u)->tarjeta()->create();
    Movimiento::factory()->for($tarjeta)->de('ZARA', -200, Categoria::Ropa, '2026-11-10')->create();

    $serie = app(Patrimonio::class)->serie($u, CarbonImmutable::parse('2026-11-09'), CarbonImmutable::parse('2026-11-11'));

    expect($serie)->toHaveCount(3)
        ->and($serie[0])->toBe(['fecha' => '2026-11-09', 'cuentas' => 450000, 'inversiones' => 0, 'deudas' => 0, 'neto' => 450000])
        ->and($serie[2])->toBe(['fecha' => '2026-11-11', 'cuentas' => 450000, 'inversiones' => 0, 'deudas' => 20000, 'neto' => 430000]);
});

it('el patrimonio cuenta lo que pasó antes del periodo', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    Movimiento::factory()->for($c)->de('NOMINA', 2000, Categoria::Ingresos, '2026-10-28')->create();
    Movimiento::factory()->for($c)->de('MERCADONA', -50, Categoria::Alimentacion, '2026-11-02')->create();

    $serie = app(Patrimonio::class)->serie($u, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-02'));

    expect(array_column($serie, 'neto'))->toBe([200000, 195000]);
});

it('el flujo cuadra y los traspasos propios no son gasto', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    Movimiento::factory()->for($c)->de('NOMINA EMPRESA', 2000, Categoria::Ingresos, '2026-11-01')->create();
    Movimiento::factory()->for($c)->de('MERCADONA', -300, Categoria::Alimentacion, '2026-11-03')->create();
    Movimiento::factory()->for($c)->de('ALQUILER', -700, Categoria::Vivienda, '2026-11-05')->create();
    Movimiento::factory()->for($c)->de('TRASPASO', -500, Categoria::Transferencias, '2026-11-06')->create();

    $f = app(FlujoDinero::class)->para($u, periodo('2026-11-01', '2026-11-30'));

    $salen = collect($f['enlaces'])->where('origen', 'Ingresos');
    expect($f['ingresos'])->toBe(200000)
        ->and($f['gastos'])->toBe(100000)
        ->and($f['ahorro'])->toBe(100000)
        ->and($salen->sum('valor'))->toBe(200000)
        ->and($salen->pluck('destino')->all())->toBe(['Vivienda y suministros', 'Alimentación y súper', 'Ahorro'])
        ->and(collect($f['enlaces'])->firstWhere('destino', 'Ingresos'))->toBe(['origen' => 'Nómina', 'destino' => 'Ingresos', 'valor' => 200000])
        ->and(collect($f['nodos'])->pluck('nombre'))->not->toContain('Transferencias propias');
});

it('con déficit aparece el nodo Déficit', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    Movimiento::factory()->for($c)->de('NOMINA', 1000, Categoria::Ingresos, '2026-11-01')->create();
    Movimiento::factory()->for($c)->de('TALLER', -1300, Categoria::Transporte, '2026-11-03')->create();

    $f = app(FlujoDinero::class)->para($u, periodo('2026-11-01', '2026-11-30'));

    expect($f['ahorro'])->toBe(-30000)
        ->and(collect($f['enlaces'])->firstWhere('origen', 'Déficit'))->toBe(['origen' => 'Déficit', 'destino' => 'Ingresos', 'valor' => 30000]);
});

it('el periodo sale de la petición', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00'));

    expect(Periodo::desde(['periodo' => 'mes'])->toArray())->toMatchArray(['desde' => '2026-11-01', 'hasta' => '2026-11-30', 'tipo' => 'mes'])
        ->and(Periodo::desde(['periodo' => 'ano'])->toArray())->toMatchArray(['desde' => '2025-12-01', 'hasta' => '2026-11-30'])
        ->and(Periodo::desde(['periodo' => 'personalizado', 'desde' => '2026-03-01', 'hasta' => '2026-02-01'])->toArray())->toMatchArray(['desde' => '2026-02-01', 'hasta' => '2026-03-01'])
        ->and(Periodo::desde(['periodo' => 'raro'])->tipo)->toBe('mes');
});

it('el mes pasado es el periodo por defecto del panel', function () {
    $this->travelTo(CarbonImmutable::parse('2026-03-10 10:00'));

    expect(Periodo::desde(['periodo' => 'anterior'])->toArray())->toBe(['desde' => '2026-02-01', 'hasta' => '2026-02-28', 'tipo' => 'anterior'])
        ->and(Periodo::desde([], 'anterior')->tipo)->toBe('anterior');
    $this->actingAs(User::factory()->create())->get('/resumen')->assertInertia(fn ($p) => $p->where('periodo.tipo', 'anterior'));
});

it('el resumen se abre con datos y sin ellos', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->get('/resumen')->assertOk()->assertInertia(fn ($p) => $p->component('resumen')->where('vacio', true));

    $c = Cuenta::factory()->for($u)->create();
    Movimiento::factory()->for($c)->de('NOMINA', 1000, Categoria::Ingresos, now()->toDateString())->create();
    $this->actingAs($u)->get('/resumen')->assertInertia(fn ($p) => $p->where('vacio', false)
        ->where('patrimonio.actual', 100000)->has('flujo.enlaces')->has('patrimonio.serie'));
});
