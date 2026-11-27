<?php

use App\Importar\LeerValores;

it('lee importes en los formatos de los bancos', function (string $texto, ?int $centimos) {
    expect(LeerValores::importe($texto))->toBe($centimos);
})->with([
    ['1.234,56', 123456],
    ['-1.234,56', -123456],
    ['1.234,56-', -123456],
    ['-1234.56', -123456],
    ['1,234.56', 123456],
    ['12,5', 1250],
    ['  3 €', 300],
    ['(45,00)', -4500],
    ['1.234', 123400],
    ['-0,99', -99],
    ['+2.150,00 EUR', 215000],
    ['', null],
    ['abc', null],
]);

it('lee fechas en los formatos de los bancos', function (string|float $valor, ?string $esperada) {
    expect(LeerValores::fecha($valor)?->toDateString())->toBe($esperada);
})->with([
    ['05/03/2026', '2026-03-05'],
    ['05-03-26', '2026-03-05'],
    ['2026-03-05', '2026-03-05'],
    ['5/3/2026', '2026-03-05'],
    ['05.03.2026', '2026-03-05'],
    [46086.0, '2026-03-05'],
    ['46086', '2026-03-05'],
    ['31/02/2026', null],
    ['hola', null],
    ['', null],
]);

it('normaliza conceptos', function (string $concepto, string $normalizado) {
    expect(LeerValores::normalizar($concepto))->toBe($normalizado);
})->with([
    ['COMPRA TARJ. 4567********1234 MERCADONA VALENCIA', 'COMPRA TARJ MERCADONA VALENCIA'],
    ['Recibo Iberdrola Clientes, S.A.U. Ref: 0049182736451234', 'RECIBO IBERDROLA CLIENTES SAU REF'],
    ['Cafetería  la Plaça', 'CAFETERIA LA PLACA'],
    ['Bizum de Ana 600123456', 'BIZUM DE ANA'],
    ['PAGO MOVIL EN H&M 1234', 'PAGO MOVIL EN H&M 1234'],
]);
