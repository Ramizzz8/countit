<?php

return [
    // Botón «Probar la cuenta de ejemplo» y POST /demo/entrar.
    'demo' => (bool) env('COUNTIT_DEMO', true),

    // Tabla del INE con los índices nacionales general y por grupos ECOICOP (se comprueba en la tarea de inflación).
    'ine' => [
        'tabla' => env('COUNTIT_INE_TABLA', '50913'),
    ],
];
