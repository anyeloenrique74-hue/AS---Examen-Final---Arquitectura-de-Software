<?php

// Geraldine: entradas, salidas y traslados.

use App\Http\Controllers\MovimientoController;
use App\Http\Controllers\TrasladoController;
use Illuminate\Support\Facades\Route;

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::post('/datos/movimientos', [MovimientoController::class, 'registrar']);
    Route::post('/datos/traslados', [TrasladoController::class, 'trasladar']);
});
