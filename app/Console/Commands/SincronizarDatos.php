<?php

namespace App\Console\Commands;

use App\Mercado\SincronizarIpc;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('countit:datos {fuente? : ine (si no se indica, todas)}')]
#[Description('Descarga los datos públicos del día (IPC del INE) y los guarda')]
class SincronizarDatos extends Command
{
    public function handle(): int
    {
        $fuente = $this->argument('fuente');
        $tareas = ['ine' => SincronizarIpc::class];

        foreach ($tareas as $nombre => $clase) {
            if ($fuente && $fuente !== $nombre) {
                continue;
            }
            $r = app($clase)->ejecutar();
            $this->line("{$nombre}: {$r->estado}".($r->mensaje ? " — {$r->mensaje}" : " ({$r->filas} filas)"));
        }

        return self::SUCCESS;
    }
}
