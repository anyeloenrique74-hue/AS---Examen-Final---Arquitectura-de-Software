<?php

namespace App\Dominio;

use LogicException;

/** PROVISIONAL: Geraldine lo reemplaza por completo. */
final class ArmadorTraslado
{
    /**
     * @param  array{fecha:string, cantidad_origen:float, cantidad_destino:float}  $traslado
     * @param  array<string, mixed>  $origen  Producto de ProductoRepositorio
     * @param  array<string, mixed>  $destino  Producto de ProductoRepositorio
     * @param  callable():int  $numeros  Devuelve el siguiente NOREG en cada llamada
     * @return list<array<string, mixed>> Las tres filas de REGISTRO, en orden
     */
    public static function armar(array $traslado, array $origen, array $destino, string $nick, callable $numeros): array
    {
        throw new LogicException('Pendiente: Geraldine');
    }
}
