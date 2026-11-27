<?php

namespace App\Console\Commands;

use Database\Seeders\ReglasSeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('countit:preparar')]
#[Description('Migra la base de datos y carga los datos de referencia (reglas de partida)')]
class Preparar extends Command
{
    public function handle(): int
    {
        $this->call('migrate', ['--force' => true]);
        $this->call('db:seed', ['--class' => ReglasSeeder::class, '--force' => true]);

        return self::SUCCESS;
    }
}
