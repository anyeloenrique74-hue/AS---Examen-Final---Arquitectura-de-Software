<?php

// PROVISIONAL: Darikson lo reemplaza por completo.
// Deja funcionando las consultas para que el frontend no espere.

use App\Contratos\AlmacenRepositorio;
use App\Contratos\ProductoRepositorio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware('rol:ADMIN,ALMACEN')->group(function () {
    Route::get('/datos/productos', fn (Request $request, ProductoRepositorio $productos) => $productos->buscar(
        (string) $request->query('almacen', '20801'),
        array_values(array_filter(array_map('trim', explode(';', (string) $request->query('q', ''))))),
    ));
    Route::get('/datos/almacenes', fn (AlmacenRepositorio $almacenes) => $almacenes->listar());
});
