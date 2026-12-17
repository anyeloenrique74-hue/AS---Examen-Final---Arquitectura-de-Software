<?php

namespace App\Dominio;

/**
 * Cifrado de claves del sistema anterior (docs/legacy/cifrado.pas).
 *
 * Es una sustitución: cada carácter entre "0" y "~" tiene una única equivalencia.
 * Los demás (espacio, punto, guion, tildes) quedan igual, como en el original.
 */
final class CifradoLegacy
{
    // El carácter en la posición N de ORIGINAL se cambia por el de la posición N de CIFRADO.
    private const ORIGINAL = '0123456789:;<=>?@ABCDEFGHIJKLMNOPQRSTUVWXYZ[\\]^_`abcdefghijklmnopqrstuvwxyz{|}~';

    private const CIFRADO = 'MjyJ^v=qgew/pX`{b?Hx\\48][lf<RzUd}WaouV|~2T5>QI1BC6_:NLFO30DKh7;kcZ9ArstGPim@YSE';

    public static function encriptar(string $texto): string
    {
        return strtr($texto, self::tabla());
    }

    public static function desencriptar(string $texto): string
    {
        return strtr($texto, array_flip(self::tabla()));
    }

    /** @return array<string, string> */
    private static function tabla(): array
    {
        return array_combine(str_split(self::ORIGINAL), str_split(self::CIFRADO));
    }
}
