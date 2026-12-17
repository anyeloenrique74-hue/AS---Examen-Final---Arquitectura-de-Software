<?php

// Nicol: pantallas. Solo devuelven la vista; los datos llegan por las rutas /datos/*.

use Illuminate\Support\Facades\Route;

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::view('/', 'inicio');
    Route::view('/movimientos', 'movimientos');
    Route::view('/traslados', 'traslados');
    Route::view('/almacenes', 'almacenes');
});
