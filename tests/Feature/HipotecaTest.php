<?php

use App\Finanzas\CuotaHipoteca;
use App\Finanzas\Patrimonio;
use App\Mercado\SincronizarEuribor;
use App\Models\Cuenta;
use App\Models\Euribor;
use App\Models\Hipoteca;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00')));

it('calcula la cuota francesa', function () {
    expect(CuotaHipoteca::cuota(14800000, 22, 2.5 + 0.79))->toBe(78849)
        ->and(CuotaHipoteca::cuota(14800000, 22, 3.2 + 0.79))->toBe(84307)
        ->and(CuotaHipoteca::cuota(1200000, 1, 0))->toBe(100000);
});

it('compara la cuota con el último Euríbor', function () {
    Euribor::create(['periodo' => '2025-10-01', 'valor' => 2.5]);
    Euribor::create(['periodo' => '2026-10-01', 'valor' => 3.2]);
    $h = Hipoteca::create(['user_id' => User::factory()->create()->id, 'capital_pendiente_centimos' => 14800000, 'anos_restantes' => 22, 'diferencial' => 0.79, 'mes_revision' => 3]);

    expect(app(CuotaHipoteca::class)->comparar($h))->toMatchArray([
        'euribor_anterior' => 2.5, 'euribor_ultimo' => 3.2,
        'cuota_actual' => 78849, 'cuota_nueva' => 84307,
        'diferencia_mes' => 5458, 'diferencia_ano' => 65496,
        'fecha_dato' => '2026-10', 'proxima_revision' => '2027-03',
    ]);
});

it('sin Euríbor guardado no compara', function () {
    $h = Hipoteca::create(['user_id' => User::factory()->create()->id, 'capital_pendiente_centimos' => 100, 'anos_restantes' => 1, 'diferencial' => 1, 'mes_revision' => 1]);

    expect(app(CuotaHipoteca::class)->comparar($h))->toBeNull();
});

it('el patrimonio resta la hipoteca', function () {
    $u = User::factory()->create();
    Cuenta::factory()->for($u)->create(['saldo_inicial_centimos' => 500000]);
    Hipoteca::create(['user_id' => $u->id, 'capital_pendiente_centimos' => 14800000, 'anos_restantes' => 22, 'diferencial' => 0.79, 'mes_revision' => 3]);

    $hoy = app(Patrimonio::class)->serie($u, CarbonImmutable::today(), CarbonImmutable::today())[0];

    expect($hoy['deudas'])->toBe(14800000)->and($hoy['neto'])->toBe(500000 - 14800000);
});

it('si se indica el valor de la vivienda, suma al patrimonio', function () {
    $u = User::factory()->create();
    Cuenta::factory()->for($u)->create(['saldo_inicial_centimos' => 500000]);
    Hipoteca::create(['user_id' => $u->id, 'capital_pendiente_centimos' => 14800000, 'valor_vivienda_centimos' => 23000000, 'anos_restantes' => 22, 'diferencial' => 0.79, 'mes_revision' => 3]);

    $hoy = app(Patrimonio::class)->serie($u, CarbonImmutable::today(), CarbonImmutable::today())[0];

    expect($hoy['neto'])->toBe(500000 + 23000000 - 14800000);
});

it('lee el Euríbor del BCE y, si falla, conserva lo guardado', function () {
    Http::fake(['data-api.ecb.europa.eu/*' => Http::sequence()
        ->push(file_get_contents(base_path('tests/fixtures/euribor.csv')))
        ->push('', 503)]);

    expect(app(SincronizarEuribor::class)->ejecutar()->estado)->toBe('ok')
        ->and(Euribor::count())->toBe(34)
        ->and((float) Euribor::firstWhere('periodo', '2026-10-01')->valor)->toBe(3.239);
    expect(app(SincronizarEuribor::class)->ejecutar()->estado)->toBe('error')
        ->and(Euribor::count())->toBe(34);
});

it('cada persona ve y guarda solo su hipoteca', function () {
    $u = User::factory()->create();
    $this->actingAs($u)->put('/hipoteca', ['capital_pendiente' => '148.000', 'anos_restantes' => 22, 'diferencial' => '0,79', 'mes_revision' => 3])->assertRedirect();
    expect($u->hipoteca->capital_pendiente_centimos)->toBe(14800000)->and($u->hipoteca->diferencial)->toBe(0.79);

    $otra = User::factory()->create();
    $this->actingAs($otra)->get('/hipoteca')->assertOk()->assertInertia(fn ($p) => $p->component('hipoteca')->where('hipoteca', null));
    $this->actingAs($otra)->delete('/hipoteca')->assertRedirect();
    expect($u->fresh()->hipoteca)->not->toBeNull();
});
