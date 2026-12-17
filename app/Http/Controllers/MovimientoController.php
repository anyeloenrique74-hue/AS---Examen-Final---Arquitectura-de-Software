<?php

namespace App\Http\Controllers;

use App\Http\Requests\MovimientoRequest;
use App\Servicios\MovimientoServicio;
use DomainException;
use Illuminate\Http\JsonResponse;

class MovimientoController extends Controller
{
    public function __construct(private readonly MovimientoServicio $servicio) {}

    public function registrar(MovimientoRequest $request): JsonResponse
    {
        try {
            $resultado = $this->servicio->registrar($request->validated(), (string) $request->session()->get('nick'));
        } catch (DomainException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }

        return response()->json($resultado, 201);
    }
}
