<?php

use App\Finanzas\Categoria;
use App\Finanzas\DetectarAvisos;
use App\Importar\AdivinarColumnas;
use App\Importar\Correspondencia;
use App\Importar\ImportarMovimientos;
use App\Importar\LeerValores;
use App\Mercado\SincronizarIpc;
use App\Models\Aviso;
use App\Models\Cuenta;
use App\Models\IndiceIpc;
use App\Models\Instrumento;
use App\Models\Movimiento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\InstrumentosSeeder;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00')));

function cargo(Cuenta $c, string $concepto, float $euros, string $fecha, Categoria $cat = Categoria::Ocio): Movimiento
{
    return Movimiento::factory()->for($c)->de($concepto, -$euros, $cat, $fecha)->create();
}

// 1. Una referencia larguísima en la columna de importe no puede romper nada.
it('un número enorme no es un importe (y no da error)', function () {
    expect(LeerValores::importe('12345678901234567890'))->toBeNull()
        ->and(LeerValores::importe('-99999999999999999999,99'))->toBeNull()
        ->and(LeerValores::importe('9.999.999.999,99'))->toBe(999999999999);
});

// 2. Los avisos que ya no son verdad desaparecen.
it('una suscripción cancelada o borrada deja de avisar', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    foreach (['2026-03-10', '2026-04-10', '2026-05-10'] as $f) {
        cargo($c, 'GIMNASIO CANCELADO', 30, $f);
    }
    $vivos = collect(['2026-09-12', '2026-10-12', '2026-11-12'])->map(fn ($f) => cargo($c, 'SPOTIFY', 11.99, $f));

    app(DetectarAvisos::class)->para($u);
    expect($u->avisos()->pluck('clave')->all())->toBe(['suscripcion:SPOTIFY']);

    $vivos->each->delete();
    app(DetectarAvisos::class)->para($u);
    expect($u->avisos()->count())->toBe(0);
});

it('lo descartado se conserva aunque deje de detectarse', function () {
    $u = User::factory()->create();
    Aviso::create(['user_id' => $u->id, 'tipo' => 'suscripcion', 'clave' => 'suscripcion:X', 'titulo' => 'X', 'detalle' => 'X', 'descartado_en' => now()]);

    app(DetectarAvisos::class)->para($u);

    expect($u->avisos()->count())->toBe(1);
});

// 3. Las suscripciones anuales también (al menos 3 cargos).
it('detecta una suscripción anual', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    foreach (['2024-02-01', '2025-02-01', '2026-02-01'] as $f) {
        cargo($c, 'AMAZON PRIME ANUAL', 49.90, $f);
    }

    app(DetectarAvisos::class)->para($u);
    $a = $u->avisos()->where('tipo', 'suscripcion')->sole();

    expect($a->datos['al_ano'])->toBe(4990)->and($a->datos['al_mes'])->toBe(416)->and($a->datos['proximo'])->toBe('2027-02-01');
});

// 4. Quien no ha verificado el email puede borrar su cuenta.
it('sin verificar el email se puede borrar la cuenta', function () {
    $u = User::factory()->unverified()->create(['password' => 'una-clave-larga']);

    $this->actingAs($u)->delete('/settings/profile', ['password' => 'una-clave-larga'])->assertRedirect('/');

    expect(User::find($u->id))->toBeNull();
});

// 5. Buscar una referencia no puede devolverlo todo.
it('buscar un número o un signo no devuelve todos los movimientos', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    cargo($c, 'NETFLIX', 13.99, '2026-11-01');
    $ver = fn (string $q) => $this->actingAs($u)->get('/movimientos?q='.urlencode($q))->assertOk()->viewData('page')['props']['movimientos']['total'];

    expect($ver('123456'))->toBe(0)->and($ver('%'))->toBe(0)->and($ver('netflix'))->toBe(1);
    $this->actingAs($u)->get('/movimientos?q[]=x')->assertOk();
});

// 7. Un archivo sin fila de cabecera no pierde su primer movimiento.
it('sin cabecera, la primera fila también es un movimiento', function () {
    $c = Cuenta::factory()->create();
    $filas = [['01/11/2026', 'CAFE', '-2,00'], ['02/11/2026', 'PAN', '-1,00']];

    $r = app(ImportarMovimientos::class)->ejecutar($c, $filas, new Correspondencia(0, 0, 1, 2), 'sin-cabecera.csv');

    expect($r->nuevos)->toBe(2)->and($r->errores)->toBe(0);
});

it('con cabecera, la cabecera no se importa', function () {
    $c = Cuenta::factory()->create();
    $filas = [['Fecha', 'Concepto', 'Importe'], ['01/11/2026', 'CAFE', '-2,00']];

    $r = app(ImportarMovimientos::class)->ejecutar($c, $filas, (new AdivinarColumnas)->adivinar($filas), 'x.csv');

    expect($r->nuevos)->toBe(1)->and($r->errores)->toBe(0);
});

// 8. Una respuesta del INE a medias no borra las variaciones guardadas.
it('una respuesta parcial del INE no borra las variaciones', function () {
    IndiceIpc::create(['grupo' => 'general', 'periodo' => '2026-10-01', 'indice' => 100, 'variacion_anual' => 4.9]);
    Http::fake(['servicios.ine.es/*' => Http::response(json_encode([
        ['Nombre' => 'Nacional. Índice general. Índice. ', 'Data' => [['Anyo' => 2026, 'FK_Periodo' => 10, 'Valor' => 121.5]]],
    ]))]);

    app(SincronizarIpc::class)->ejecutar();

    $f = IndiceIpc::where('grupo', 'general')->sole();
    expect($f->variacion_anual)->toBe(4.9)->and($f->indice)->toBe(121.5);
});

// 10. El CSV exportado no ejecuta fórmulas al abrirlo en una hoja de cálculo.
it('la exportación neutraliza fórmulas y saltos de línea', function () {
    $u = User::factory()->create();
    $c = Cuenta::factory()->for($u)->create();
    cargo($c, "=HYPERLINK(\"http://x\")\nfila", 1, '2026-11-01');

    $csv = $this->actingAs($u)->get('/movimientos/exportar')->streamedContent();

    expect($csv)->toContain("\"'=HYPERLINK(\"\"http://x\"\")")->not->toContain(';=HYPERLINK')
        ->and(substr_count(trim($csv), ';-1,00'))->toBe(1);
});

// 11. Números escritos a la española.
it('1.500 participaciones son mil quinientas', function () {
    $this->seed(InstrumentosSeeder::class);
    $u = User::factory()->create();
    $ibe = Instrumento::firstWhere('simbolo', 'IBE');

    $this->actingAs($u)->post('/posiciones', ['instrumento_id' => $ibe->id, 'participaciones' => '1.500', 'precio_medio' => '11,40', 'fecha_compra' => '2026-02-01'])->assertRedirect();
    $this->actingAs($u)->post('/posiciones', ['instrumento_id' => $ibe->id, 'participaciones' => '0,5', 'precio_medio' => '11.40', 'fecha_compra' => '2026-02-01'])->assertRedirect();
    $this->actingAs($u)->post('/posiciones', ['instrumento_id' => $ibe->id, 'participaciones' => 'abc', 'precio_medio' => '11', 'fecha_compra' => '2026-02-01'])->assertSessionHasErrors('participaciones');

    expect($u->posiciones()->orderBy('id')->pluck('participaciones')->all())->toBe([1500.0, 0.5])
        ->and($u->posiciones()->orderBy('id')->pluck('precio_medio')->all())->toBe([11.4, 11.4]);
});

it('la hipoteca no guarda un diferencial o un valor que no entiende', function () {
    $u = User::factory()->create();
    $datos = ['capital_pendiente' => '100.000', 'anos_restantes' => 20, 'diferencial' => '0,79', 'mes_revision' => 3];

    $this->actingAs($u)->put('/hipoteca', [...$datos, 'diferencial' => 'abc'])->assertSessionHasErrors('diferencial');
    $this->actingAs($u)->put('/hipoteca', [...$datos, 'valor_vivienda' => 'mucho'])->assertSessionHasErrors('valor_vivienda');
    expect($u->hipoteca()->exists())->toBeFalse();
});

// 13. Sin textos en inglés en los ajustes.
it('los ajustes del perfil no tienen textos en inglés', function () {
    $tsx = file_get_contents(resource_path('js/pages/settings/profile.tsx'));

    expect($tsx)->not->toContain('Your email address')->not->toContain('Click here')->not->toContain('A new verification');

    $borrar = file_get_contents(resource_path('js/components/delete-user.tsx'));
    expect($borrar)->not->toContain('Delete your account')->not->toContain('Warning')->not->toContain('Are you sure');
});
