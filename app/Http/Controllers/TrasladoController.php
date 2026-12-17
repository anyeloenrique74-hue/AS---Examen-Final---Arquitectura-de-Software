<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrasladoRequest;
use App\Servicios\TrasladoServicio;
use DomainException;
use Illuminate\Http\JsonResponse;

class TrasladoController extends Controller
{
    public function __construct(private readonly TrasladoServicio $servicio) {}

    public function trasladar(TrasladoRequest $request): JsonResponse
    {
        try {
            $resultado = $this->servicio->trasladar($request->validated(), (string) $request->session()->get('nick'));
        } catch (DomainException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }

        return response()->json($resultado, 201);
    }
}
