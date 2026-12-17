<?php

namespace App\Dominio;

use DomainException;

/** Se lanza cuando una salida o un traslado pide más de lo que hay en stock. */
final class StockInsuficiente extends DomainException
{
    public static function de(string $descripcion): self
    {
        return new self("Stock insuficiente de $descripcion");
    }
}
