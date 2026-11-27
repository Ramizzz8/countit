<?php

return [
    // Botón «Probar la cuenta de ejemplo» y POST /demo/entrar.
    'demo' => (bool) env('COUNTIT_DEMO', true),

    // Estadísticas de visitas sin cookies (GoatCounter autoalojado). Vacío = sin contador.
    'goatcounter' => env('COUNTIT_GOATCOUNTER'),

    // Tabla del INE con los índices nacionales general y por grupos ECOICOP v2, la vigente desde 2026.
    'ine' => [
        'tabla' => env('COUNTIT_INE_TABLA', '76125'),
    ],
];
