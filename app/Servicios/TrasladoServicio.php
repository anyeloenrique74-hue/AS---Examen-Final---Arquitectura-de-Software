<?php

namespace App\Servicios;

use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use App\Dominio\ArmadorTraslado;
use App\Dominio\StockInsuficiente;
use DomainException;

/** Traslada stock de un producto a otro: se guardan las tres filas o ninguna. */
final class TrasladoServicio
{
    public function __construct(
        private readonly RegistroRepositorio $registros,
        private readonly ProductoRepositorio $productos,
    ) {}

    /**
     * @param  array{cuenta_origen:string, cantidad_origen:float, cuenta_destino:string, cantidad_destino:float, fecha:string}  $datos
     * @return array{dual:int, filas:int}
     */
    public function trasladar(array $datos, string $nick): array
    {
        $cuentaOrigen = (string) $datos['cuenta_origen'];
        $cuentaDestino = (string) $datos['cuenta_destino'];
        $traslado = [
            'fecha' => $datos['fecha'],
            'cantidad_origen' => (float) $datos['cantidad_origen'],
            'cantidad_destino' => (float) $datos['cantidad_destino'],
        ];

        if ($cuentaOrigen === $cuentaDestino) {
            throw new DomainException('El producto de origen y el de destino deben ser distintos.');
        }
        if ($traslado['cantidad_origen'] <= 0 || $traslado['cantidad_destino'] <= 0) {
            throw new DomainException('Las cantidades deben ser mayores que 0.');
        }
        if (abs($traslado['cantidad_origen'] - $traslado['cantidad_destino']) > 1e-9) {
            throw new DomainException('La cantidad de destino debe ser igual a la de origen.');
        }

        return $this->registros->enTransaccion(function () use ($cuentaOrigen, $cuentaDestino, $traslado, $nick) {
            // Se bloquean en orden de cuenta para que dos traslados cruzados no se esperen entre sí.
            $cuentas = [$cuentaOrigen, $cuentaDestino];
            sort($cuentas, SORT_STRING);
            $encontrados = [];
            foreach ($cuentas as $cuenta) {
                $encontrados[$cuenta] = $this->productos->porCuenta($cuenta)
                    ?? throw new DomainException("No existe el producto con cuenta $cuenta.");
            }
            $origen = $encontrados[$cuentaOrigen];
            $destino = $encontrados[$cuentaDestino];

            if ($traslado['cantidad_origen'] > (float) $origen['stock'] + 1e-9) {
                throw StockInsuficiente::de($origen['descripcion']);
            }

            $filas = ArmadorTraslado::armar($traslado, $origen, $destino, $nick, fn () => $this->registros->siguienteNumero());
            foreach ($filas as $fila) {
                $this->registros->insertar($fila);
            }

            return ['dual' => $filas[0]['DUAL'], 'filas' => count($filas)];
        });
    }
}
