<?php

// PROVISIONAL: Nicol lo reemplaza por completo.

use Illuminate\Support\Facades\Route;

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::view('/', 'inicio');
});
