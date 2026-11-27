<?php

use App\Finanzas\Categoria;

it('las categorías de consumo tienen grupo del IPC y las demás no', function () {
    $consumo = array_filter(Categoria::cases(), fn (Categoria $c) => $c->esConsumo());

    expect(Categoria::cases())->toHaveCount(19)
        ->and($consumo)->toHaveCount(13)
        ->and(Categoria::consumo())->toBe(array_values($consumo));
    foreach (Categoria::cases() as $c) {
        expect($c->grupoIpc() !== null)->toBe($c->esConsumo())
            ->and($c->etiqueta())->not->toBe('');
    }
    expect(Categoria::Alimentacion->grupoIpc())->toBe('01')
        ->and(Categoria::Seguros->grupoIpc())->toBe('12');
});
