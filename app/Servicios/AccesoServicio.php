<?php

namespace App\Servicios;

use App\Contratos\UsuarioRepositorio;
use App\Dominio\CifradoLegacy;

final class AccesoServicio
{
    /** Categorías de FBUSERSV4 que pueden usar el sistema web. */
    public const ROLES_WEB = ['ADMIN', 'ALMACEN'];

    public function __construct(private readonly UsuarioRepositorio $usuarios) {}

    /**
     * Comprueba el usuario y la clave del sistema anterior.
     *
     * Se cifra lo que escribió el usuario y se compara con lo guardado: la clave de la
     * base nunca se descifra ni se modifica, para que el sistema anterior la siga usando.
     *
     * @return array{nick:string, nombre:string, rol:string}|null null si no coinciden
     */
    public function entrar(string $nick, string $clave): ?array
    {
        $usuario = $this->usuarios->buscarPorNick(trim($nick));

        // Un usuario sin clave guardada no puede entrar.
        if ($usuario === null || $clave === '' || (string) $usuario['clave'] === '') {
            return null;
        }
        if (! hash_equals((string) $usuario['clave'], CifradoLegacy::encriptar($clave))) {
            return null;
        }

        return [
            'nick' => $usuario['nick'],
            'nombre' => trim((string) $usuario['nombre']) ?: $usuario['nick'],
            'rol' => strtoupper(trim((string) $usuario['categoria'])),
        ];
    }

    public function puedeUsarLaWeb(string $rol): bool
    {
        return in_array($rol, self::ROLES_WEB, true);
    }
}
