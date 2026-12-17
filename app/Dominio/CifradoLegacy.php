<?php

namespace App\Dominio;

use LogicException;

/** PROVISIONAL: Darikson lo reemplaza por completo. */
final class CifradoLegacy
{
    public static function encriptar(string $texto): string
    {
        throw new LogicException('Pendiente: Darikson');
    }

    public static function desencriptar(string $texto): string
    {
        throw new LogicException('Pendiente: Darikson');
    }
}
