<?php

namespace App\Infraestructura\Firebird;

use App\Contratos\ProductoRepositorio;

/** Los productos son las cuentas hijas de un almacén en CUENTAS (ULINK = cuenta del almacén). */
final class ProductoFirebird implements ProductoRepositorio
{
    private const COLUMNAS = 'LINK, PRODUCTO, DETALLE, UNIDAD, ULINK, PC, PU, CANTIDAD';

    public function __construct(private readonly Conexion $conexion) {}

    public function buscar(string $almacen, array $palabras): array
    {
        $sql = 'SELECT FIRST 100 '.self::COLUMNAS.' FROM CUENTAS WHERE ULINK = ?';
        $parametros = [$almacen];

        foreach ($palabras as $palabra) {
            // CONTAINING no distingue mayúsculas. El CAST evita que Firebird tome el largo del
            // parámetro de PRODUCTO (VARCHAR 18) y falle con textos más largos.
            $sql .= ' AND (DETALLE CONTAINING CAST(? AS VARCHAR(250)) OR PRODUCTO CONTAINING CAST(? AS VARCHAR(250)))';
            $palabra = mb_substr($palabra, 0, 250);
            $parametros[] = $palabra;
            $parametros[] = $palabra;
        }
        $sql .= ' ORDER BY DETALLE';

        return array_map(self::aProducto(...), $this->conexion->filas($sql, $parametros));
    }

    public function porCuenta(string $cuenta): ?array
    {
        // Solo productos: cuentas cuyo padre es un almacén (hijo de 208). Así no acepta 20801.
        $sql = 'SELECT '.self::COLUMNAS.' FROM CUENTAS WHERE LINK = ?'
            ." AND ULINK IN (SELECT A.LINK FROM CUENTAS A WHERE A.ULINK = '208')";

        // Dentro de una transacción, bloquea la fila hasta el COMMIT o ROLLBACK.
        if ($this->conexion->enTransaccion()) {
            $sql .= ' WITH LOCK';
        }

        $fila = $this->conexion->fila($sql, [$cuenta]);

        return $fila === null ? null : self::aProducto($fila);
    }

    private static function aProducto(array $fila): array
    {
        return [
            'cuenta' => trim((string) $fila['LINK']),
            'codigo' => trim((string) $fila['PRODUCTO']),
            'descripcion' => trim((string) $fila['DETALLE']),
            'unidad' => trim((string) $fila['UNIDAD']),
            'almacen' => trim((string) $fila['ULINK']),
            'pc' => (float) $fila['PC'],
            'pu' => (float) $fila['PU'],
            'stock' => (float) $fila['CANTIDAD'],
        ];
    }
}
