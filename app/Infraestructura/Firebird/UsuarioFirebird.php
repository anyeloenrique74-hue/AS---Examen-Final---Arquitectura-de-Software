<?php

namespace App\Infraestructura\Firebird;

use App\Contratos\UsuarioRepositorio;

final class UsuarioFirebird implements UsuarioRepositorio
{
    public function __construct(private readonly Conexion $conexion) {}

    public function buscarPorNick(string $nick): ?array
    {
        $fila = $this->conexion->fila(
            'SELECT NICK, CATEGORIA, CLAVE, NOMBRE FROM FBUSERSV4 WHERE UPPER(NICK) = UPPER(?)',
            [trim($nick)],
        );

        if ($fila === null) {
            return null;
        }

        return [
            'nick' => trim((string) $fila['NICK']),
            'categoria' => trim((string) $fila['CATEGORIA']),
            // La clave se devuelve cifrada, tal como está guardada.
            'clave' => trim((string) $fila['CLAVE']),
            'nombre' => trim((string) $fila['NOMBRE']),
        ];
    }
}
