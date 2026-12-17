<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\AlmacenController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ReporteController;
use Illuminate\Support\Facades\Route;

Route::get('/login', [AccesoController::class, 'formulario'])->name('login');
Route::post('/login', [AccesoController::class, 'entrar'])->middleware('throttle:10,1');
Route::post('/logout', [AccesoController::class, 'salir'])->name('logout');

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::get('/datos/productos', [ProductoController::class, 'buscar']);
    Route::get('/datos/almacenes', [AlmacenController::class, 'listar']);
});

Route::middleware('rol:ADMIN')->group(function () {
    Route::get('/reportes/movimientos', [ReporteController::class, 'movimientos']);
});
