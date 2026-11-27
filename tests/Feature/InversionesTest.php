<?php

use App\Finanzas\Patrimonio;
use App\Finanzas\ValorarInversiones;
use App\Mercado\ClienteBce;
use App\Mercado\FuentePrecios;
use App\Mercado\SincronizarCambios;
use App\Mercado\SincronizarPrecios;
use App\Models\Cuenta;
use App\Models\Instrumento;
use App\Models\Posicion;
use App\Models\PrecioInstrumento;
use App\Models\TipoCambio;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\InstrumentosSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00'));
    $this->seed(InstrumentosSeeder::class);
});

function precio(string $simbolo, string $fecha, float $cierre): void
{
    PrecioInstrumento::create(['instrumento_id' => Instrumento::firstWhere('simbolo', $simbolo)->id, 'fecha' => $fecha, 'apertura' => $cierre, 'maximo' => $cierre, 'minimo' => $cierre, 'cierre' => $cierre]);
}

it('el catálogo trae 10 instrumentos y se puede sembrar dos veces', function () {
    $this->seed(InstrumentosSeeder::class);

    expect(Instrumento::count())->toBe(10)
        ->and(Instrumento::firstWhere('simbolo', 'AAPL')->divisa)->toBe('USD');
});

it('valora en euros lo que cotiza en dólares con el cambio del día del precio', function () {
    $u = User::factory()->create();
    Posicion::create(['user_id' => $u->id, 'instrumento_id' => Instrumento::firstWhere('simbolo', 'AAPL')->id, 'participaciones' => 10, 'precio_medio' => 150, 'fecha_compra' => '2026-01-10']);
    precio('AAPL', '2026-11-26', 200);
    TipoCambio::create(['divisa' => 'USD', 'fecha' => '2026-11-26', 'por_euro' => 1.08]);
    TipoCambio::create(['divisa' => 'USD', 'fecha' => '2026-01-09', 'por_euro' => 1.10]);

    $p = app(ValorarInversiones::class)->posiciones($u)[0];

    expect($p['valor'])->toBe(185185)
        ->and($p['coste'])->toBe(136364)
        ->and($p['ganancia'])->toBe(185185 - 136364)
        ->and($p['fecha_precio'])->toBe('2026-11-26');
});

it('sin precio la posición se ve sin valor y no rompe el total', function () {
    $u = User::factory()->create();
    Posicion::create(['user_id' => $u->id, 'instrumento_id' => Instrumento::firstWhere('simbolo', 'IBE')->id, 'participaciones' => 100, 'precio_medio' => 12, 'fecha_compra' => '2026-01-10']);

    $p = app(ValorarInversiones::class)->posiciones($u)[0];

    expect($p['valor'])->toBeNull()->and($p['coste'])->toBe(120000)
        ->and(app(ValorarInversiones::class)->valorAlDia($u, CarbonImmutable::today()))->toBe(0);
});

it('el patrimonio suma las inversiones', function () {
    $u = User::factory()->create();
    Cuenta::factory()->for($u)->create(['saldo_inicial_centimos' => 100000]);
    Posicion::create(['user_id' => $u->id, 'instrumento_id' => Instrumento::firstWhere('simbolo', 'IBE')->id, 'participaciones' => 100, 'precio_medio' => 12, 'fecha_compra' => '2026-01-10']);
    precio('IBE', '2026-11-20', 15);

    $serie = app(Patrimonio::class)->serie($u, CarbonImmutable::parse('2026-11-19'), CarbonImmutable::parse('2026-11-21'));

    expect(array_column($serie, 'inversiones'))->toBe([0, 150000, 150000])
        ->and($serie[2]['neto'])->toBe(250000);
});

it('lee el CSV del BCE', function () {
    Http::fake(['data-api.ecb.europa.eu/*' => Http::response(file_get_contents(base_path('tests/fixtures/bce.csv')))]);

    $c = collect(app(ClienteBce::class)->cambios(['USD', 'GBP', 'CHF'], CarbonImmutable::parse('2026-11-20')));

    expect($c)->toHaveCount(9)
        ->and($c->firstWhere(fn ($x) => $x['divisa'] === 'USD' && $x['fecha'] === '2026-11-27')['por_euro'])->toBe(1.0957);
});

it('lee los precios diarios y, si la fuente falla, conserva lo guardado', function () {
    Http::fake([
        'query1.finance.yahoo.com/*' => Http::sequence()
            ->push(file_get_contents(base_path('tests/fixtures/yahoo-aapl.json')))
            ->push('', 429),
        'data-api.ecb.europa.eu/*' => Http::response(file_get_contents(base_path('tests/fixtures/bce.csv'))),
    ]);
    $aapl = Instrumento::firstWhere('simbolo', 'AAPL');

    $velas = app(FuentePrecios::class)->historico($aapl, CarbonImmutable::parse('2026-10-01'));
    expect($velas)->toHaveCount(5)->and(end($velas)['cierre'])->toBe(358.75);

    Http::fake(['*' => Http::response('', 500)]);
    $r = app(SincronizarPrecios::class)->ejecutar();
    expect($r->estado)->toBe('error')->and(PrecioInstrumento::count())->toBe(0);

    precio('AAPL', '2026-11-20', 300);
    app(SincronizarPrecios::class)->ejecutar();
    expect(PrecioInstrumento::count())->toBe(1);
});

it('sincroniza los cambios del BCE', function () {
    Http::fake(['data-api.ecb.europa.eu/*' => Http::response(file_get_contents(base_path('tests/fixtures/bce.csv')))]);

    expect(app(SincronizarCambios::class)->ejecutar()->estado)->toBe('ok')
        ->and(TipoCambio::count())->toBe(9);
});

it('gestiona las posiciones propias y no las ajenas', function () {
    $u = User::factory()->create();
    $ibe = Instrumento::firstWhere('simbolo', 'IBE');

    $this->actingAs($u)->post('/posiciones', ['instrumento_id' => $ibe->id, 'participaciones' => '120', 'precio_medio' => '11,40', 'fecha_compra' => '2026-02-01'])->assertRedirect();
    $p = $u->posiciones()->first();
    expect($p->participaciones)->toBe(120.0)->and($p->precio_medio)->toBe(11.4);

    $this->actingAs($u)->get('/inversiones')->assertOk()->assertInertia(fn ($pg) => $pg->component('inversiones')->has('posiciones', 1)->has('catalogo', 10));

    $otra = User::factory()->create();
    $this->actingAs($otra)->delete("/posiciones/{$p->id}")->assertNotFound();
    $this->actingAs($otra)->get("/inversiones/{$ibe->id}/velas")->assertOk();
    $this->actingAs($u)->delete("/posiciones/{$p->id}")->assertRedirect();
    expect(Posicion::count())->toBe(0);
});
