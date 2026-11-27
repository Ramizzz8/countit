<?php

namespace Database\Seeders;

use App\Models\Regla;
use Illuminate\Database\Seeder;

/** Reglas de partida (sin dueña). Idempotente: se puede ejecutar en cada arranque. */
class ReglasSeeder extends Seeder
{
    public function run(): void
    {
        foreach (require database_path('data/reglas.php') as $categoria => $textos) {
            foreach ($textos as $i => $texto) {
                // Las más largas y específicas primero («REPSOL LUZ» antes que «REPSOL»).
                Regla::updateOrCreate(
                    ['user_id' => null, 'texto' => $texto],
                    ['categoria' => $categoria, 'prioridad' => mb_strlen($texto)],
                );
            }
        }
    }
}
