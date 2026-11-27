<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Datos de referencia (idempotentes): reglas de partida. Las cuentas de ejemplo se crean desde la web. */
    public function run(): void
    {
        $this->call(ReglasSeeder::class);
    }
}
