<?php

use Illuminate\Support\Facades\Schedule;

// Las cuentas de ejemplo caducan a las 24 horas.
Schedule::command('countit:limpiar-demo')->hourly();
