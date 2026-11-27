<?php

namespace App\Console\Commands;

use App\Demo\LimpiarCuentasDemo;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('countit:limpiar-demo')]
#[Description('Borra las cuentas de ejemplo caducadas (y las más antiguas si hay demasiadas)')]
class LimpiarDemo extends Command
{
    public function handle(LimpiarCuentasDemo $limpiar): int
    {
        $this->info('Cuentas de ejemplo borradas: '.$limpiar->ejecutar());

        return self::SUCCESS;
    }
}
