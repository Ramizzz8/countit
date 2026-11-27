<?php

namespace App\Console\Commands;

use App\Models\Euribor;
use App\Models\IndiceIpc;
use App\Models\PrecioInstrumento;
use Database\Seeders\InstrumentosSeeder;
use Database\Seeders\ReglasSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('countit:preparar')]
#[Description('Migra la base de datos y carga los datos de referencia (reglas de partida y catálogo de inversiones)')]
class Preparar extends Command
{
    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => ReglasSeeder::class, '--force' => true]);
        $this->call('db:seed', ['--class' => InstrumentosSeeder::class, '--force' => true]);

        // Primer arranque: los datos públicos se descargan ya, sin esperar a la tarea de la madrugada.
        if (IndiceIpc::count() === 0 || PrecioInstrumento::count() === 0 || Euribor::count() === 0) {
            $this->call('countit:datos');
        }

        return self::SUCCESS;
    }
}
