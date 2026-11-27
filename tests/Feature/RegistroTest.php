<?php

use App\Models\Cuenta;
use App\Models\Movimiento;
use App\Models\Posicion;
use App\Models\Regla;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

it('registrarse envía la verificación y empieza por la bienvenida', function () {
    Notification::fake();

    $this->post('/register', [
        'name' => 'Lucía', 'email' => 'lucia@ejemplo.es', 'password' => 'una-clave-larga', 'password_confirmation' => 'una-clave-larga',
    ])->assertRedirect('/bienvenida');

    $u = User::firstWhere('email', 'lucia@ejemplo.es');
    expect($u->es_demo)->toBeFalse()->and($u->caduca_en)->toBeNull();
    Notification::assertSentTo($u, VerifyEmail::class);
});

it('los correos de la cuenta van en español y con el nombre de Countit', function () {
    $u = User::factory()->unverified()->create();

    expect((new VerifyEmail)->toMail($u)->subject)->toBe('Confirma tu email en Countit')
        ->and((new ResetPassword('token'))->toMail($u)->subject)->toBe('Cambia tu contraseña de Countit');
});

it('sin verificar el email se puede usar el panel, con un aviso', function () {
    $u = User::factory()->unverified()->create();

    $this->actingAs($u)->get('/resumen')->assertOk()->assertInertia(fn ($p) => $p->where('auth.verificado', false));
});

it('la bienvenida pide primero una cuenta y luego el extracto', function () {
    $u = User::factory()->create();

    $this->actingAs($u)->get('/bienvenida')->assertInertia(fn ($p) => $p->component('bienvenida')->where('paso', 1));
    $this->actingAs($u)->post('/cuentas', ['nombre' => 'Nómina', 'tipo' => 'corriente']);
    $this->actingAs($u)->get('/bienvenida')->assertInertia(fn ($p) => $p->where('paso', 2));

    $this->actingAs($u)->post('/bienvenida/terminar')->assertRedirect('/resumen');
    expect($u->fresh()->bienvenida_en)->not->toBeNull();
});

it('limita las altas desde una misma IP', function () {
    Notification::fake();
    foreach (range(1, 5) as $n) {
        auth()->logout();
        $this->post('/register', ['name' => "Ana {$n}", 'email' => "ana{$n}@ejemplo.es", 'password' => 'una-clave-larga', 'password_confirmation' => 'una-clave-larga'])->assertRedirect('/bienvenida');
    }
    auth()->logout();

    $this->post('/register', ['name' => 'Ana 6', 'email' => 'ana6@ejemplo.es', 'password' => 'una-clave-larga', 'password_confirmation' => 'una-clave-larga'])->assertTooManyRequests();
});

it('borrar la cuenta borra todo lo suyo', function () {
    $u = User::factory()->create(['password' => 'una-clave-larga']);
    $c = Cuenta::factory()->for($u)->create();
    Movimiento::factory()->for($c)->count(3)->create();
    Regla::create(['user_id' => $u->id, 'texto' => 'X', 'categoria' => 'ocio', 'prioridad' => 1]);
    $u->plantillasImportacion()->create(['firma' => str_repeat('a', 64), 'columnas' => []]);
    $otra = Cuenta::factory()->create();

    $this->actingAs($u)->delete('/settings/profile', ['password' => 'una-clave-larga'])->assertRedirect();

    expect(User::find($u->id))->toBeNull()
        ->and(Cuenta::where('user_id', $u->id)->count())->toBe(0)
        ->and(Movimiento::count())->toBe(0)
        ->and(Regla::where('user_id', $u->id)->count())->toBe(0)
        ->and(DB::table('plantillas_importacion')->count())->toBe(0)
        ->and(Posicion::count())->toBe(0)
        ->and($otra->fresh())->not->toBeNull();
});

it('la privacidad es pública', function () {
    $this->get('/privacidad')->assertOk()->assertInertia(fn ($p) => $p->component('privacidad'));
});
