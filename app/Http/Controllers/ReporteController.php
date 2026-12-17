<?php

namespace App\Http\Controllers;

use App\Contratos\RegistroRepositorio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ReporteController extends Controller
{
    /** Máximo de filas que entrega RegistroRepositorio::listar(). */
    private const LIMITE = 500;

    public function movimientos(Request $request, RegistroRepositorio $registros): View
    {
        $fechas = [
            'desde' => $request->query('desde') ?? now()->subDays(30)->toDateString(),
            'hasta' => $request->query('hasta') ?? now()->toDateString(),
        ];

        $validacion = Validator::make($fechas, [
            'desde' => ['bail', 'string', 'date_format:Y-m-d'],
            'hasta' => ['bail', 'string', 'date_format:Y-m-d', 'after_or_equal:desde'],
        ], [
            'desde.*' => 'La fecha inicial no es válida.',
            'hasta.after_or_equal' => 'La fecha final no puede ser anterior a la inicial.',
            'hasta.*' => 'La fecha final no es válida.',
        ]);

        $filas = $validacion->fails() ? [] : $registros->listar($fechas['desde'], $fechas['hasta']);

        return view('reportes.movimientos', [
            'desde' => is_string($fechas['desde']) ? $fechas['desde'] : '',
            'hasta' => is_string($fechas['hasta']) ? $fechas['hasta'] : '',
            'filas' => $filas,
            'limite' => self::LIMITE,
        ])->withErrors($validacion);
    }
}
