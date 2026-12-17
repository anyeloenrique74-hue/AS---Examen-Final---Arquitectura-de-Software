<?php

namespace App\Contratos;

interface UsuarioRepositorio
{
    /**
     * Busca sin distinguir mayúsculas. La clave viene cifrada, tal como está en FBUSERSV4.
     *
     * @return array{nick:string, categoria:string, clave:string, nombre:string}|null
     */
    public function buscarPorNick(string $nick): ?array;
}
