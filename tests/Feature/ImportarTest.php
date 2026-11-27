<?php

use App\Finanzas\Saldos;
use App\Importar\AdivinarColumnas;
use App\Importar\ImportarMovimientos;
use App\Importar\LectorExtracto;
use App\Models\Cuenta;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Filas de un CSV escrito en el test (separador ;). */
function filasCsv(string ...$lineas): array
{
    return array_map(fn ($l) => explode(';', $l), $lineas);
}

function importar(Cuenta $c, array $filas, string $archivo = 'extracto.csv')
{
    return app(ImportarMovimientos::class)->ejecutar($c, $filas, (new AdivinarColumnas)->adivinar($filas), $archivo);
}

function fixtureFilas(string $nombre): array
{
    $ruta = base_path("tests/fixtures/extractos/{$nombre}");

    return (new LectorExtracto)->leer($ruta, pathinfo($ruta, PATHINFO_EXTENSION));
}

it('importa un extracto y no duplica al subirlo otra vez', function () {
    $c = Cuenta::factory()->create();

    $primera = importar($c, fixtureFilas('bbva.xlsx'), 'bbva.xlsx');
    $segunda = importar($c, fixtureFilas('bbva.xlsx'), 'bbva.xlsx');

    expect($primera->nuevos)->toBe(4)->and($primera->errores)->toBe(0)
        ->and($segunda->nuevos)->toBe(0)->and($segunda->repetidos)->toBe(4)
        ->and($c->movimientos()->count())->toBe(4)
        ->and($c->movimientos()->where('concepto', 'NETFLIX.COM')->value('importe_centimos'))->toBe(-1399);
});

it('dos extractos solapados no duplican', function () {
    $c = Cuenta::factory()->create();
    importar($c, filasCsv('Fecha;Concepto;Importe', '10/01/2026;A;-1,00', '10/02/2026;B;-2,00'));
    $r = importar($c, filasCsv('Fecha;Concepto;Importe', '10/02/2026;B;-2,00', '10/03/2026;C;-3,00'));

    expect($r->nuevos)->toBe(1)->and($r->repetidos)->toBe(1)->and($c->movimientos()->count())->toBe(3);
});

it('dos cafés iguales el mismo día son dos movimientos', function () {
    $c = Cuenta::factory()->create();

    expect(importar($c, fixtureFilas('caixa.csv'))->nuevos)->toBe(4)
        ->and($c->movimientos()->where('concepto', 'BAR PEPE')->count())->toBe(2);
});

it('lista las filas que no se pudieron leer', function () {
    $c = Cuenta::factory()->create();

    $r = importar($c, fixtureFilas('ing-1252.csv'));

    expect($r->nuevos)->toBe(2)->and($r->errores)->toBe(1)
        ->and($r->errores_detalle)->toBe([['fila' => 6, 'motivo' => 'Fecha no válida: «31/02/2026»']]);
});

it('cargo y abono en columnas separadas', function () {
    $c = Cuenta::factory()->create();
    importar($c, fixtureFilas('santander-cargo-abono.csv'));

    expect($c->movimientos()->orderBy('fecha')->pluck('importe_centimos')->all())->toBe([-1230, 2000]);
});

it('el saldo del banco manda', function () {
    $c = Cuenta::factory()->create(['saldo_inicial_centimos' => 0]);
    importar($c, fixtureFilas('bbva.xlsx'));

    expect(app(Saldos::class)->actual($c->fresh()))->toBe(403071)
        ->and(app(Saldos::class)->alDia($c->fresh(), CarbonImmutable::parse('2026-01-03')))->toBe(194071);
});

it('el saldo manda también con el extracto de más nuevo a más antiguo', function () {
    $c = Cuenta::factory()->create();
    importar($c, filasCsv('Fecha;Concepto;Importe;Saldo', '02/01/2026;B;-5,00;95,00', '02/01/2026;A;-10,00;100,00', '01/01/2026;N;110,00;110,00'));

    expect(app(Saldos::class)->actual($c->fresh()))->toBe(9500)
        ->and($c->fresh()->saldo_inicial_centimos)->toBe(0);
});

it('detecta huecos entre extractos', function () {
    $c = Cuenta::factory()->create();
    importar($c, filasCsv('Fecha;Concepto;Importe;Saldo', '01/01/2026;A;-10,00;90,00', '05/01/2026;C;-5,00;55,00'));

    expect(app(Saldos::class)->huecos($c))->toBe([['desde' => '2026-01-01', 'hasta' => '2026-01-05', 'diferencia' => -3000]]);
});

it('desde la web: vista previa, confirmar y recordar las columnas del banco', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    $archivo = fn () => new UploadedFile(base_path('tests/fixtures/extractos/santander-cargo-abono.csv'), 'santander.csv', 'text/csv', null, true);

    $this->actingAs($u)->post('/importar/vista-previa', ['cuenta_id' => $c->id, 'archivo' => $archivo()])->assertRedirect('/importar');
    $vista = $this->actingAs($u)->get('/importar')->assertInertia(fn ($p) => $p->component('importar')
        ->where('vista.correspondencia.cargo', 3)->where('vista.total', 2)->has('vista.filas'))
        ->viewData('page')['props']['vista'];

    // La persona cambia el concepto a la columna 1 por error y lo corrige: se guarda lo que confirma.
    $columnas = ['filaCabecera' => 2, 'fecha' => 0, 'concepto' => 2, 'cargo' => 3, 'abono' => 4, 'saldo' => 5];
    $this->actingAs($u)->post('/importar/confirmar', ['clave' => $vista['clave'], 'columnas' => $columnas])->assertRedirect();
    expect($c->movimientos()->count())->toBe(2)->and($u->plantillasImportacion()->count())->toBe(1);

    // Segunda vez: la clave ya no sirve y la vista previa trae la correspondencia guardada.
    $this->actingAs($u)->post('/importar/confirmar', ['clave' => $vista['clave'], 'columnas' => $columnas])->assertSessionHasErrors('clave');
    $this->actingAs($u)->post('/importar/vista-previa', ['cuenta_id' => $c->id, 'archivo' => $archivo()]);
    $this->actingAs($u)->get('/importar')->assertInertia(fn ($p) => $p->where('vista.recordada', true));
});

it('el archivo no se guarda', function () {
    Storage::fake('local');
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    $archivo = new UploadedFile(base_path('tests/fixtures/extractos/caixa.csv'), 'caixa.csv', 'text/csv', null, true);

    $this->actingAs($u)->post('/importar/vista-previa', ['cuenta_id' => $c->id, 'archivo' => $archivo])->assertRedirect('/importar');

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('no se puede importar en la cuenta de otra persona', function () {
    $u = User::factory()->create();
    $ajena = Cuenta::factory()->create();
    $archivo = new UploadedFile(base_path('tests/fixtures/extractos/caixa.csv'), 'caixa.csv', 'text/csv', null, true);

    $this->actingAs($u)->post('/importar/vista-previa', ['cuenta_id' => $ajena->id, 'archivo' => $archivo])->assertSessionHasErrors('cuenta_id');
});

it('rechaza archivos que no son extractos', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();

    $this->actingAs($u)->post('/importar/vista-previa', ['cuenta_id' => $c->id, 'archivo' => UploadedFile::fake()->create('foto.pdf', 10)])->assertSessionHasErrors('archivo');
});
