<?php

namespace App\Dominio;

use LogicException;

/** PROVISIONAL: Geraldine lo reemplaza por completo. */
final class ArmadorMovimiento
{
    /**
     * @param  array{tipo:string, detalle:string, documento:string, fecha:string, turno:int}  $documento
     * @param  list<array<string, mixed>>  $productos  Producto de ProductoRepositorio más la clave "cantidad"
     * @param  callable():int  $numeros  Devuelve el siguiente NOREG en cada llamada
     * @return list<array<string, mixed>> Filas de REGISTRO, en el orden en que se insertan
     */
    public static function armar(array $documento, array $productos, string $nick, callable $numeros): array
    {
        throw new LogicException('Pendiente: Geraldine');
    }
}
