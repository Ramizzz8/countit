<?php

namespace App\Console\Commands;

use App\Mercado\SincronizarCambios;
use App\Mercado\SincronizarEuribor;
use App\Mercado\SincronizarIpc;
use App\Mercado\SincronizarPrecios;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('countit:datos {fuente? : ine, bce, precios o euribor (si no se indica, todas)}')]
#[Description('Descarga los datos públicos del día (IPC del INE, cambios y Euríbor del BCE y precios de mercado) y los guarda')]
class SincronizarDatos extends Command
{
    public function handle(): int
    {
        $fuente = $this->argument('fuente');
        $tareas = ['ine' => SincronizarIpc::class, 'bce' => SincronizarCambios::class, 'precios' => SincronizarPrecios::class, 'euribor' => SincronizarEuribor::class];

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
