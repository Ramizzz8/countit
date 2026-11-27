<?php

use App\Finanzas\Categoria;
use App\Finanzas\Categorizador;
use App\Importar\AdivinarColumnas;
use App\Importar\ImportarMovimientos;
use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Regla;
use App\Models\User;
use Database\Seeders\ReglasSeeder;

beforeEach(fn () => $this->seed(ReglasSeeder::class));

it('categoriza con las reglas de partida', function (string $concepto, Categoria $categoria) {
    expect(app(Categorizador::class)->categorizar(User::factory()->create(), $concepto))->toBe($categoria);
})->with([
    ['COMPRA TARJ MERCADONA VALENCIA', Categoria::Alimentacion],
    ['RECIBO IBERDROLA CLIENTES SAU REF', Categoria::Vivienda],
    ['NETFLIXCOM', Categoria::Ocio],
    ['NOMINA EMPRESA SL', Categoria::Ingresos],
    ['PRESTAMO HIPOTECARIO 0049', Categoria::Hipoteca],
    ['TRASPASO A CUENTA AHORRO', Categoria::Transferencias],
]);

it('sin regla queda sin categoría', function () {
    expect(app(Categorizador::class)->categorizar(User::factory()->create(), 'XYZZY 123'))->toBeNull();
});

it('las reglas de partida no se duplican al sembrar dos veces', function () {
    $antes = Regla::whereNull('user_id')->count();
    $this->seed(ReglasSeeder::class);

    expect(Regla::whereNull('user_id')->count())->toBe($antes)->and($antes)->toBeGreaterThanOrEqual(60);
});

it('las reglas propias van antes', function () {
    $u = User::factory()->create();
    Regla::create(['user_id' => $u->id, 'texto' => 'MERCADONA', 'categoria' => Categoria::Hogar, 'prioridad' => 1]);

    expect(app(Categorizador::class)->categorizar($u, 'COMPRA MERCADONA'))->toBe(Categoria::Hogar)
        ->and(app(Categorizador::class)->categorizar(User::factory()->create(), 'COMPRA MERCADONA'))->toBe(Categoria::Alimentacion);
});

it('el comercio de un concepto es su palabra más significativa', function (string $concepto, string $comercio) {
    expect(Categorizador::comercio($concepto))->toBe($comercio);
})->with([
    ['COMPRA TARJ BAR PEPE MADRID', 'PEPE'],
    ['RECIBO IBERDROLA CLIENTES SAU', 'IBERDROLA'],
    ['PAGO MOVIL EN GLOVO', 'GLOVO'],
    ['BIZUM', ''],
]);

it('importar ya categoriza', function () {
    $c = Cuenta::factory()->create();
    $filas = [['Fecha', 'Concepto', 'Importe'], ['01/02/2026', 'COMPRA MERCADONA', '-10,00'], ['02/02/2026', 'XYZZY', '-1,00']];

    app(ImportarMovimientos::class)->ejecutar($c, $filas, (new AdivinarColumnas)->adivinar($filas), 'x.csv');

    expect($c->movimientos()->orderBy('fecha')->get()->map(fn ($m) => [$m->categoria, $m->categoria_por])->all())
        ->toBe([[Categoria::Alimentacion, 'regla'], [Categoria::SinCategoria, 'ninguna']]);
});

it('al corregir un movimiento sugiere la regla y la aplica a los parecidos', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    $bares = collect(['01', '02', '03'])->map(fn ($d) => Movimiento::factory()->for($c)->de('COMPRA TARJ BAR PEPE MADRID', -2.1, Categoria::SinCategoria, "2026-02-{$d}")->create());
    $amano = Movimiento::factory()->for($c)->de('BAR PEPE MADRID', -30, Categoria::Ocio, '2026-02-04')->create(['categoria_por' => 'persona']);

    $this->actingAs($u)->patch("/movimientos/{$bares[0]->id}", ['categoria' => 'restaurantes'])
        ->assertSessionHas('sugerencia', ['texto' => 'PEPE', 'categoria' => 'restaurantes', 'cuantos' => 2]);
    expect($bares[0]->fresh()->categoria_por)->toBe('persona');

    $this->actingAs($u)->post('/reglas', ['texto' => 'PEPE', 'categoria' => 'restaurantes', 'aplicar' => true])->assertRedirect();

    expect($bares->map(fn ($m) => $m->fresh()->categoria)->unique()->all())->toBe([Categoria::Restaurantes])
        ->and($amano->fresh()->categoria)->toBe(Categoria::Ocio)
        ->and($u->reglas()->count())->toBe(1);
});

it('no se toca la regla de otra persona ni las de partida', function () {
    $u = User::factory()->create();
    $ajena = Regla::create(['user_id' => User::factory()->create()->id, 'texto' => 'X', 'categoria' => Categoria::Ocio, 'prioridad' => 1]);
    $partida = Regla::whereNull('user_id')->first();

    $this->actingAs($u)->delete("/reglas/{$ajena->id}")->assertNotFound();
    $this->actingAs($u)->delete("/reglas/{$partida->id}")->assertNotFound();
    expect(Regla::find($ajena->id))->not->toBeNull();
});

it('no se cambia la categoría de un movimiento ajeno', function () {
    $m = Movimiento::factory()->create();

    $this->actingAs(User::factory()->create())->patch("/movimientos/{$m->id}", ['categoria' => 'ocio'])->assertNotFound();
});
