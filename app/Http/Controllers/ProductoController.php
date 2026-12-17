<?php

namespace App\Http\Controllers;

use App\Contratos\ProductoRepositorio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    /** Busca por palabras separadas con punto y coma: "ajinomen;Gallina". */
    public function buscar(Request $request, ProductoRepositorio $productos): JsonResponse
    {
        $datos = $request->validate([
            'almacen' => ['nullable', 'string', 'max:32'],
            'q' => ['nullable', 'string', 'max:100'],
        ], [
            'almacen.*' => 'El almacén no es válido.',
            'q.*' => 'La búsqueda admite hasta 100 caracteres.',
        ]);

        $palabras = array_map(trim(...), explode(';', $datos['q'] ?? ''));
        $palabras = array_values(array_filter($palabras, fn (string $palabra) => $palabra !== ''));

        return response()->json($productos->buscar($datos['almacen'] ?? '20801', $palabras));
    }
}
