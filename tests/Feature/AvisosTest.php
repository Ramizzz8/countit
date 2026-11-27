<?php

use App\Demo\CrearCuentaDemo;
use App\Finanzas\DetectarAvisos;
use App\Models\Aviso;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\ReglasSeeder;

beforeEach(function () {
    $this->seed(ReglasSeeder::class);
    $this->travelTo(CarbonImmutable::parse('2026-11-27 10:00'));
});

it('con el año de ejemplo detecta suscripciones, la subida de Netflix y el taller', function () {
    $u = app(CrearCuentaDemo::class)->ejecutar('127.0.0.1');
    Aviso::query()->delete();

    app(DetectarAvisos::class)->para($u);

    $suscripciones = $u->avisos()->where('tipo', 'suscripcion')->pluck('clave')->all();
    expect($suscripciones)->toContain('suscripcion:NETFLIXCOM', 'suscripcion:SPOTIFY', 'suscripcion:BASIC', 'suscripcion:MOVISTAR')
        ->and($suscripciones)->not->toContain('suscripcion:MERCADONA', 'suscripcion:PRESTAMO', 'suscripcion:IBERDROLA')
        ->and($u->avisos()->where('tipo', 'subida')->where('clave', 'like', 'subida:NETFLIXCOM:%')->count())->toBe(1)
        ->and($u->avisos()->where('tipo', 'gasto_raro')->get()->pluck('titulo')->implode(' '))->toContain('TALLER MECANICO');

    $netflix = $u->avisos()->firstWhere('clave', 'suscripcion:NETFLIXCOM');
    expect($netflix->datos['al_mes'])->toBe(1599)->and($netflix->datos['al_ano'])->toBe(19188);
});

it('lo descartado no vuelve a aparecer', function () {
    $u = app(CrearCuentaDemo::class)->ejecutar('127.0.0.1');
    $a = $u->avisos()->firstWhere('clave', 'suscripcion:SPOTIFY');

    $this->actingAs($u)->post("/avisos/{$a->id}/descartar")->assertRedirect();
    app(DetectarAvisos::class)->para($u);

    expect($a->fresh()->descartado_en)->not->toBeNull()
        ->and($u->avisos()->whereNull('descartado_en')->where('clave', 'suscripcion:SPOTIFY')->count())->toBe(0);
    $this->actingAs($u)->get('/avisos')->assertOk()->assertInertia(fn ($p) => $p->component('avisos')
        ->where('avisos', fn ($lista) => collect($lista)->pluck('clave')->doesntContain('suscripcion:SPOTIFY')));
});

it('los avisos de otra persona no se tocan', function () {
    $u = app(CrearCuentaDemo::class)->ejecutar('127.0.0.1');
    $a = $u->avisos()->first();

    $this->actingAs(User::factory()->create())->post("/avisos/{$a->id}/descartar")->assertNotFound();
    expect($a->fresh()->descartado_en)->toBeNull();
});
