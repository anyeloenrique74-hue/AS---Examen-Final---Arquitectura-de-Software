<?php

namespace App\Http\Controllers;

use App\Contratos\AlmacenRepositorio;
use Illuminate\Http\JsonResponse;

class AlmacenController extends Controller
{
    public function listar(AlmacenRepositorio $almacenes): JsonResponse
    {
        return response()->json($almacenes->listar());
    }
}
