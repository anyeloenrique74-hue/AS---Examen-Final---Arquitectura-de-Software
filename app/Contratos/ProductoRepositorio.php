<?php

namespace App\Contratos;

/**
 * Cada producto es un arreglo con: cuenta, codigo, descripcion, unidad, almacen (string)
 * y pc, pu, stock (float).
 */
interface ProductoRepositorio
{
    /**
     * Productos del almacén cuya descripción o código contiene TODAS las palabras,
     * sin distinguir mayúsculas. Sin palabras, devuelve los primeros. Máximo 100.
     *
     * @param  list<string>  $palabras
     * @return list<array<string, mixed>>
     */
    public function buscar(string $almacen, array $palabras): array;

    /**
     * Producto por su cuenta (CUENTAS.LINK). Dentro de una transacción bloquea la fila,
     * para que dos usuarios no saquen el mismo stock a la vez.
     *
     * @return array<string, mixed>|null
     */
    public function porCuenta(string $cuenta): ?array;
}
