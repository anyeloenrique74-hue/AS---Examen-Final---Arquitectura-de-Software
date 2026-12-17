<?php

namespace App\Infraestructura\Memoria;

use App\Contratos\UsuarioRepositorio;

final class UsuarioMemoria implements UsuarioRepositorio
{
    public function __construct(private readonly BaseMemoria $base) {}

    public function buscarPorNick(string $nick): ?array
    {
        foreach ($this->base->datos['usuarios'] as $usuario) {
            if (mb_strtoupper($usuario['nick']) === mb_strtoupper($nick)) {
                return $usuario;
            }
        }

        return null;
    }
}
