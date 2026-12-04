<?php

use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(fn () => $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00')));

it('la portada enseña el año de ejemplo con datos que cuadran', function () {
    $this->get('/')->assertOk()->assertInertia(fn ($p) => $p->component('welcome')
        ->where('demo', true)
        ->has('resumenMensual', 12)
        ->where('resumenMensual.11.mes', '2026-10')
        ->where('resumenMensual.0.mes', '2025-11')
        ->has('mes.categorias')
        ->where('mes.etiqueta', 'octubre de 2026')
        ->where('mes.ahorro', fn ($v) => is_int($v))
        ->has('ejemplos', 4)
        ->has('ano', 365)
        ->where('ano.364', fn ($v) => is_int($v) && $v >= 0));

    $mes = $this->get('/')->viewData('page')['props']['mes'];
    expect($mes['ingresos'] - $mes['gastos'])->toBe($mes['ahorro'])
        ->and(array_sum(array_column($mes['categorias'], 'total')))->toBeLessThanOrEqual($mes['gastos']);
});

it('la portada sabe si ya has entrado', function () {
    $this->actingAs(User::factory()->create())->get('/')->assertInertia(fn ($p) => $p->where('dentro', true));
});

it('sin modo demo la portada no ofrece la cuenta de ejemplo', function () {
    config(['countit.demo' => false]);

    $this->get('/')->assertInertia(fn ($p) => $p->where('demo', false));
});
