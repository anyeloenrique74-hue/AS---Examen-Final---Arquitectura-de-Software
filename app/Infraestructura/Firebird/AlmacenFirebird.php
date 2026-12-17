<?php

namespace App\Infraestructura\Firebird;

use App\Contratos\AlmacenRepositorio;

/** Los almacenes son las cuentas hijas de 208 (Almacenes). */
final class AlmacenFirebird implements AlmacenRepositorio
{
    public function __construct(private readonly Conexion $conexion) {}

    public function listar(): array
    {
        $filas = $this->conexion->filas("SELECT LINK, DETALLE FROM CUENTAS WHERE ULINK = '208' ORDER BY LINK");

        return array_map(fn (array $fila) => [
            'cuenta' => trim((string) $fila['LINK']),
            'nombre' => trim((string) $fila['DETALLE']),
        ], $filas);
    }
}
