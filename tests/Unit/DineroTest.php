<?php

use App\Finanzas\Dinero;

it('Dinero formatea en español', function (int $c, string $texto) {
    expect(Dinero::texto($c))->toBe($texto);
})->with([
    [123456, '1.234,56 €'],
    [-1230, '-12,30 €'],
    [0, '0,00 €'],
    [100000000, '1.000.000,00 €'],
]);
