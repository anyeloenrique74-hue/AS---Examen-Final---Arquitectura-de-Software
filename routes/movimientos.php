<?php

// PROVISIONAL: Geraldine lo reemplaza por completo.
// Responde como si guardara, para que el frontend no espere.

use Illuminate\Support\Facades\Route;

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::post('/datos/movimientos', fn () => response()->json(['dual' => 642952, 'filas' => 2], 201));
    Route::post('/datos/traslados', fn () => response()->json(['dual' => 642955, 'filas' => 3], 201));
});
