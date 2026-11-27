<?php

use Illuminate\Support\Facades\Schedule;

// Las cuentas de ejemplo caducan a las 24 horas.
Schedule::command('countit:limpiar-demo')->hourly();

// Datos públicos (IPC del INE): una vez al día, de madrugada.
Schedule::command('countit:datos')->dailyAt('06:30')->withoutOverlapping();
