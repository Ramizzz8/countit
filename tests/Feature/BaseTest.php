<?php

use App\Models\Cuenta;
use App\Models\User;

it('usa español y Madrid', function () {
    expect(app()->getLocale())->toBe('es')
        ->and(config('app.timezone'))->toBe('Europe/Madrid')
        ->and(config('app.name'))->toBe('Countit');
});

it('una persona no ve la cuenta de otra', function () {
    $ana = User::factory()->create();
    $bea = User::factory()->create();
    $cuenta = Cuenta::factory()->for($ana)->create();

    $this->actingAs($bea)->patch("/cuentas/{$cuenta->id}", ['nombre' => 'Mía'])->assertNotFound();
    $this->actingAs($bea)->delete("/cuentas/{$cuenta->id}")->assertNotFound();
    expect($cuenta->fresh()->nombre)->not->toBe('Mía');
});

it('se crean y se listan las cuentas propias', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->post('/cuentas', ['nombre' => 'Nómina', 'tipo' => 'corriente', 'banco' => 'BBVA', 'ultimos4' => '4821'])->assertRedirect();
    $this->actingAs($u)->post('/cuentas', ['nombre' => 'Mal', 'tipo' => 'corriente', 'ultimos4' => 'ES12'])->assertSessionHasErrors('ultimos4');

    $this->actingAs($u)->get('/cuentas')->assertOk()
        ->assertInertia(fn ($p) => $p->component('cuentas')->has('cuentas', 1)->where('cuentas.0.nombre', 'Nómina'));
});
