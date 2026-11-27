<?php

use App\Importar\AdivinarColumnas;
use App\Importar\LectorExtracto;

function extracto(string $nombre): array
{
    $ruta = base_path("tests/fixtures/extractos/{$nombre}");

    return (new LectorExtracto)->leer($ruta, pathinfo($ruta, PATHINFO_EXTENSION));
}

it('lee cada formato y adivina sus columnas', function (string $archivo, array $esperado) {
    $m = (new AdivinarColumnas)->adivinar(extracto($archivo));

    expect($m->toArray())->toBe($esperado);
})->with([
    'BBVA xlsx' => ['bbva.xlsx', ['filaCabecera' => 3, 'fecha' => 1, 'concepto' => 2, 'importe' => 4, 'cargo' => null, 'abono' => null, 'saldo' => 6]],
    'CaixaBank csv' => ['caixa.csv', ['filaCabecera' => 0, 'fecha' => 1, 'concepto' => 0, 'importe' => 2, 'cargo' => null, 'abono' => null, 'saldo' => 3]],
    'ING Windows-1252' => ['ing-1252.csv', ['filaCabecera' => 2, 'fecha' => 0, 'concepto' => 3, 'importe' => 5, 'cargo' => null, 'abono' => null, 'saldo' => 6]],
    'Santander cargo y abono' => ['santander-cargo-abono.csv', ['filaCabecera' => 2, 'fecha' => 0, 'concepto' => 2, 'importe' => null, 'cargo' => 3, 'abono' => 4, 'saldo' => 5]],
]);

it('convierte Windows-1252 a UTF-8', function () {
    expect(extracto('ing-1252.csv')[3][3])->toBe('Cafetería Plaça Major');
});

it('las fechas de Excel llegan como texto legible', function () {
    expect(extracto('bbva.xlsx')[4][1])->toBe('2026-01-02')
        ->and(extracto('bbva.xlsx')[4][4])->toBe('-45.30');
});

it('no acepta más de 20.000 filas', function () {
    $ruta = tempnam(sys_get_temp_dir(), 'ext');
    file_put_contents($ruta, "Fecha;Concepto;Importe\n".str_repeat("01/01/2026;X;-1,00\n", 20001));

    expect(fn () => (new LectorExtracto)->leer($ruta, 'csv'))->toThrow(InvalidArgumentException::class, '20.000');
    unlink($ruta);
});

it('solo acepta CSV o Excel', function () {
    expect(fn () => (new LectorExtracto)->leer(__FILE__, 'pdf'))->toThrow(InvalidArgumentException::class, 'CSV o Excel');
});

it('la firma no depende de mayúsculas ni espacios', function () {
    $a = new AdivinarColumnas;

    expect($a->firma(['Fecha', 'Concepto', 'Importe']))->toBe($a->firma([' FECHA ', 'concepto', 'IMPORTE']))
        ->and($a->firma(['Fecha', 'Concepto']))->not->toBe($a->firma(['Fecha', 'Importe']));
});

it('sin columnas de fecha no hay cabecera', function () {
    expect((new AdivinarColumnas)->adivinar([['Hola', 'Adiós'], ['1', '2']])->fecha)->toBeNull();
});
