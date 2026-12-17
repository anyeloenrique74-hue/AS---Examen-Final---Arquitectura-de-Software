<?php

return [
    // "memoria": datos de prueba, sin Firebird. "firebird": base del sistema anterior.
    'datos' => env('INVENTARIO_DATOS', 'memoria'),

    // Solo en modo memoria: guarda los cambios entre peticiones. Vacío = no guarda.
    'archivo' => env('INVENTARIO_ARCHIVO', storage_path('app/memoria.json')),

    'firebird' => [
        'dsn' => env('FB_DSN'),
        'usuario' => env('FB_USUARIO'),
        'clave' => env('FB_CLAVE'),
    ],
];
