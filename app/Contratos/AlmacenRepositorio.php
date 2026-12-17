<?php

namespace App\Contratos;

interface AlmacenRepositorio
{
    /** @return list<array{cuenta:string, nombre:string}> */
    public function listar(): array;
}
