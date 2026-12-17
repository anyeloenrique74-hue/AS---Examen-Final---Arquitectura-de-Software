<?php

namespace App\Infraestructura\Memoria;

use App\Contratos\AlmacenRepositorio;

final class AlmacenMemoria implements AlmacenRepositorio
{
    public function __construct(private readonly BaseMemoria $base) {}

    public function listar(): array
    {
        return $this->base->datos['almacenes'];
    }
}
