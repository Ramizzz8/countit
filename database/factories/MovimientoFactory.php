<?php

namespace Database\Factories;

use App\Finanzas\Categoria;
use App\Models\Cuenta;
use App\Models\Movimiento;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Movimiento> */
class MovimientoFactory extends Factory
{
    public function definition(): array
    {
        return [
            'cuenta_id' => Cuenta::factory(),
            'fecha' => '2026-11-02',
            'orden' => 0,
            'concepto' => 'Compra Mercadona',
            'concepto_normalizado' => 'COMPRA MERCADONA',
            'importe_centimos' => -2500,
            'categoria' => Categoria::Alimentacion,
            'categoria_por' => 'regla',
            'huella' => hash('sha256', Str::uuid()->toString()),
        ];
    }

    /** Un movimiento con concepto, importe (en euros) y categoría. */
    public function de(string $concepto, float $euros, Categoria $categoria = Categoria::SinCategoria, string $fecha = '2026-11-02'): static
    {
        return $this->state([
            'concepto' => $concepto,
            'concepto_normalizado' => mb_strtoupper($concepto),
            'importe_centimos' => (int) round($euros * 100),
            'categoria' => $categoria,
            'fecha' => $fecha,
        ]);
    }
}
