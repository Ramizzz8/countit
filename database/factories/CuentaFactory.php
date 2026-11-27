<?php

namespace Database\Factories;

use App\Models\Cuenta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Cuenta> */
class CuentaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'nombre' => 'Cuenta nómina',
            'tipo' => 'corriente',
            'banco' => 'BBVA',
            'saldo_inicial_centimos' => 0,
        ];
    }

    public function tarjeta(): static
    {
        return $this->state(['nombre' => 'Tarjeta', 'tipo' => 'tarjeta']);
    }

    public function ahorro(): static
    {
        return $this->state(['nombre' => 'Ahorro', 'tipo' => 'ahorro']);
    }
}
