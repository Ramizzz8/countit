<?php

use App\Finanzas\Categoria;
use App\Finanzas\Periodo;
use App\Finanzas\ResumenGastos;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;

function conMovimientos(): array
{
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create(['nombre' => 'Nómina']);
    Movimiento::factory()->for($c)->de('COMPRA MERCADONA', -1234.56, Categoria::Alimentacion, '2026-11-03')->create();
    Movimiento::factory()->for($c)->de('NETFLIX', -13.99, Categoria::Ocio, '2026-11-04')->create();
    Movimiento::factory()->for($c)->de('NOMINA', 2150, Categoria::Ingresos, '2026-11-28')->create();
    Movimiento::factory()->for($c)->de('TRASPASO', -300, Categoria::Transferencias, '2026-11-05')->create();
    Movimiento::factory()->for($c)->de('MERCADONA', -40, Categoria::Alimentacion, '2026-10-20')->create();

    return [$u, $c];
}

it('filtra por texto, importe, categoría y fechas', function () {
    [$u] = conMovimientos();
    $ver = fn (array $q) => $this->actingAs($u)->get('/movimientos?'.http_build_query($q))->viewData('page')['props']['movimientos']['data'];

    expect(collect($ver(['q' => 'mercadona']))->pluck('concepto')->all())->toBe(['COMPRA MERCADONA', 'MERCADONA'])
        ->and(collect($ver(['min' => '50']))->pluck('concepto')->all())->toBe(['TRASPASO', 'COMPRA MERCADONA'])
        ->and(collect($ver(['categoria' => 'ocio']))->pluck('concepto')->all())->toBe(['NETFLIX'])
        ->and(collect($ver(['desde' => '2026-11-01', 'hasta' => '2026-11-04']))->count())->toBe(2);
});

it('exporta a CSV con los filtros y solo lo propio', function () {
    [$u] = conMovimientos();
    conMovimientos();

    $csv = $this->actingAs($u)->get('/movimientos/exportar?q=mercadona')->assertOk()->streamedContent();
    $lineas = explode("\n", trim(substr($csv, 3)));

    expect(substr($csv, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($lineas[0])->toBe('Fecha;Cuenta;Concepto;Categoría;Importe')
        ->and($lineas[1])->toBe('20/10/2026;Nómina;MERCADONA;Alimentación y súper;-40,00')
        ->and($lineas[2])->toBe('03/11/2026;Nómina;COMPRA MERCADONA;Alimentación y súper;-1234,56')
        ->and($lineas)->toHaveCount(3);
});

it('crea y borra movimientos sueltos', function () {
    [$u, $c] = conMovimientos();

    $this->actingAs($u)->post('/movimientos', ['cuenta_id' => $c->id, 'fecha' => '2026-11-10', 'concepto' => 'Mercadillo', 'importe' => '-12,50', 'categoria' => 'alimentacion'])->assertRedirect();
    $m = $c->movimientos()->where('concepto', 'Mercadillo')->first();
    expect($m->importe_centimos)->toBe(-1250)->and($m->categoria_por)->toBe('persona');

    $this->actingAs($u)->delete("/movimientos/{$m->id}")->assertRedirect();
    expect(Movimiento::find($m->id))->toBeNull();
});

it('el movimiento de otra persona no se borra ni se crea en su cuenta', function () {
    [, $c] = conMovimientos();
    $otra = User::factory()->create();

    $this->actingAs($otra)->delete('/movimientos/'.$c->movimientos()->first()->id)->assertNotFound();
    $this->actingAs($otra)->post('/movimientos', ['cuenta_id' => $c->id, 'fecha' => '2026-11-10', 'concepto' => 'X', 'importe' => '1'])->assertSessionHasErrors('cuenta_id');
});

it('gastos por categoría solo cuenta consumo', function () {
    [$u] = conMovimientos();
    $p = new Periodo(CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'), 'mes');

    expect(app(ResumenGastos::class)->porCategoria($u, $p))->toBe([
        ['categoria' => 'alimentacion', 'etiqueta' => 'Alimentación y súper', 'total' => 123456],
        ['categoria' => 'ocio', 'etiqueta' => 'Ocio y cultura', 'total' => 1399],
    ]);
});

it('el calendario da un valor por día con gasto', function () {
    [$u] = conMovimientos();

    expect(app(ResumenGastos::class)->porDia($u, 2026))->toBe([['2026-10-20', 4000], ['2026-11-03', 123456], ['2026-11-04', 1399]]);
});

it('las barras por mes juntan lo pequeño en Otros', function () {
    [$u, $c] = conMovimientos();
    foreach (['ropa', 'salud', 'hogar', 'transporte', 'restaurantes', 'educacion'] as $i => $cat) {
        Movimiento::factory()->for($c)->de("X{$i}", -10 - $i, Categoria::from($cat), '2026-11-10')->create();
    }

    $r = app(ResumenGastos::class)->porMes($u, CarbonImmutable::parse('2026-11-30'), 2);

    expect($r['meses'])->toBe(['oct 26', 'nov 26'])
        ->and(array_column($r['series'], 'etiqueta'))->toHaveCount(7)
        ->and(end($r['series'])['etiqueta'])->toBe('Otros')
        ->and($r['series'][0])->toBe(['etiqueta' => 'Alimentación y súper', 'datos' => [4000, 123456]]);
});

it('cada página del panel se abre sin movimientos', function (string $url) {
    $this->actingAs(User::factory()->create())->get($url)->assertOk()->assertInertia(fn ($p) => $p->where('vacio', true));
})->with(['/resumen', '/movimientos', '/gastos']);
