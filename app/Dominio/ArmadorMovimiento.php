<?php

namespace App\Dominio;

use DomainException;

/** Arma las filas de REGISTRO de una entrada o salida, igual que el sistema anterior. */
final class ArmadorMovimiento
{
    /** Tipo => [cuenta que explica el movimiento, signo en esa cuenta]. El producto lleva el signo contrario. */
    public const TIPOS = [
        'Merma' => ['593109', 1],
        'Salidas' => ['5932', 1],
        'Sobrantes' => ['5932', -1],
    ];

    /**
     * @param  array{tipo:string, detalle:string, documento:string, fecha:string, turno:int}  $documento
     * @param  list<array<string, mixed>>  $productos  Producto de ProductoRepositorio más la clave "cantidad"
     * @param  callable():int  $numeros  Devuelve el siguiente NOREG en cada llamada
     * @return list<array<string, mixed>> Filas de REGISTRO, en el orden en que se insertan
     */
    public static function armar(array $documento, array $productos, string $nick, callable $numeros): array
    {
        $tipo = $documento['tipo'];
        if (! isset(self::TIPOS[$tipo])) {
            throw new DomainException("Tipo de movimiento no permitido: $tipo");
        }
        [$cuentaMovimiento, $signo] = self::TIPOS[$tipo];

        $dual = $numeros();
        $comunes = [
            'FECHA' => $documento['fecha'],
            'DUAL' => $dual,
            'CALCULO' => 0,
            'CANCELADO' => 0,
            'TURNO' => (int) $documento['turno'],
            'TIPO_SESION' => 3,
            'NICK' => $nick,
            'CODIGO_VENDEDOR' => $nick,
            'RESPONSABLE' => '',
            'NUMOP' => '',
        ];

        $filasCuenta = [];
        $filasProducto = [];
        foreach ($productos as $producto) {
            $cantidad = (float) $producto['cantidad'];
            $pc = (float) $producto['pc'];
            $texto = self::textoDetalle($documento, self::formatear($cantidad), $producto);

            $filasCuenta[] = [
                'NOREG' => $numeros(),
                'DETALLE' => $texto,
                'UNIDAD' => $producto['unidad'],
                'PRODUCTO' => $producto['codigo'],
                'ULINK' => $cuentaMovimiento,
                'CANTIDAD' => self::numero($signo * $cantidad),
                'PC' => self::numero($pc),
                'PV' => self::numero($pc),
                'MONTO' => self::numero($signo * $cantidad * $pc),
            ] + $comunes;

            // Solo en Sobrantes el sistema anterior escribe la cantidad negativa con dos decimales.
            $textoProducto = $tipo === 'Sobrantes'
                ? self::textoDetalle($documento, number_format(-$cantidad, 2, '.', ''), $producto)
                : $texto;

            $filasProducto[] = [
                'DETALLE' => mb_substr('Stock '.$textoProducto, 0, 64),
                'UNIDAD' => $producto['unidad'],
                'PRODUCTO' => $producto['codigo'],
                'ULINK' => $producto['cuenta'],
                'CANTIDAD' => self::numero(-$signo * $cantidad),
                'PC' => self::numero($pc),
                'PV' => self::numero($pc),
                'MONTO' => self::numero(-$signo * $cantidad * $pc),
            ] + $comunes;
        }

        // Los NOREG de los productos van después de todos los de la cuenta.
        foreach ($filasProducto as $indice => $fila) {
            $filasProducto[$indice] = ['NOREG' => $numeros()] + $fila;
        }

        return [...$filasCuenta, ...$filasProducto];
    }

    /** Redondea a 6 decimales, como REGISTRO, y deja enteros los valores sin decimales. */
    public static function numero(float $valor): int|float
    {
        $valor = round($valor, 6);

        return floor($valor) === $valor ? (int) $valor : $valor;
    }

    /** 4.0 => "4", 2.5 => "2.5". */
    private static function formatear(float $cantidad): string
    {
        return rtrim(rtrim(number_format($cantidad, 6, '.', ''), '0'), '.');
    }

    private static function textoDetalle(array $documento, string $cantidad, array $producto): string
    {
        $doc = $documento['documento'] !== '' ? ' Doc Nº'.$documento['documento'].';' : '';

        return $documento['tipo'].' '.$documento['detalle'].$doc.' '.$cantidad.' '.$producto['unidad'].' '.$producto['codigo'].';';
    }
}
