<?php

namespace App\Dominio;

/** Arma las tres filas de REGISTRO de un traslado, igual que el sistema anterior. */
final class ArmadorTraslado
{
    /**
     * @param  array{fecha:string, cantidad_origen:float, cantidad_destino:float}  $traslado
     * @param  array<string, mixed>  $origen  Producto de ProductoRepositorio
     * @param  array<string, mixed>  $destino  Producto de ProductoRepositorio
     * @param  callable():int  $numeros  Devuelve el siguiente NOREG en cada llamada
     * @return list<array<string, mixed>> Las tres filas de REGISTRO, en orden
     */
    public static function armar(array $traslado, array $origen, array $destino, string $nick, callable $numeros): array
    {
        $sale = (float) $traslado['cantidad_origen'] * (float) $origen['pc'];
        $entra = (float) $traslado['cantidad_destino'] * (float) $destino['pc'];

        $primero = $numeros();
        $comunes = [
            'FECHA' => $traslado['fecha'],
            'DUAL' => $primero,
            'CANCELADO' => 0,
            'RESTO' => 0,
            'TURNO' => 0,
            'ITEM' => 0,
            'TIPO_SESION' => 30,
            'ESPRODUCTO' => 1,
            'NICK' => $nick,
        ];

        return [
            [
                'NOREG' => $primero,
                'DETALLE' => self::detalle('TRASLADO A '.$destino['descripcion']),
                'ULINK' => $origen['cuenta'],
                'UNIDAD' => $origen['unidad'],
                'CANTIDAD' => ArmadorMovimiento::numero(-(float) $traslado['cantidad_origen']),
                'IGV' => 0.18,
                'MONTO' => ArmadorMovimiento::numero(-$sale),
                'SUBTOTAL' => ArmadorMovimiento::numero(-$sale),
            ] + self::precios($origen) + $comunes,
            [
                'NOREG' => $numeros(),
                'DETALLE' => self::detalle('TRASLADO DE '.$origen['descripcion']),
                'ULINK' => $destino['cuenta'],
                'UNIDAD' => $destino['unidad'],
                'CANTIDAD' => ArmadorMovimiento::numero((float) $traslado['cantidad_destino']),
                'IGV' => 0.18,
                'MONTO' => ArmadorMovimiento::numero($entra),
                'SUBTOTAL' => ArmadorMovimiento::numero($entra),
            ] + self::precios($destino) + $comunes,
            [
                'NOREG' => $numeros(),
                'DETALLE' => self::detalle('Dif. por traslado de productos '.$origen['cuenta'].' a '.$destino['cuenta']),
                'ULINK' => $destino['cuenta'],
                'UNIDAD' => null,
                // NULL y no 0: así el trigger solo recalcula el monto y no toca el stock.
                'CANTIDAD' => null,
                'IGV' => null,
                'MONTO' => ArmadorMovimiento::numero($sale - $entra),
                'SUBTOTAL' => ArmadorMovimiento::numero($sale - $entra),
            ] + self::precios($destino) + $comunes,
        ];
    }

    private static function precios(array $producto): array
    {
        return [
            'PC' => ArmadorMovimiento::numero((float) $producto['pc']),
            'PV' => ArmadorMovimiento::numero((float) $producto['pc']),
            'PU' => ArmadorMovimiento::numero((float) $producto['pu']),
            'PU_OR' => ArmadorMovimiento::numero((float) $producto['pu']),
        ];
    }

    /** DETALLE admite 250 caracteres. */
    private static function detalle(string $texto): string
    {
        return mb_substr($texto, 0, 250);
    }
}
