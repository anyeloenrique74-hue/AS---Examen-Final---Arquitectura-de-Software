<?php

namespace App\Servicios;

use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use App\Dominio\ArmadorMovimiento;
use App\Dominio\StockInsuficiente;
use DomainException;

/** Registra entradas y salidas de stock en una sola transacción. */
final class MovimientoServicio
{
    public function __construct(
        private readonly RegistroRepositorio $registros,
        private readonly ProductoRepositorio $productos,
    ) {}

    /**
     * @param  array{tipo:string, detalle?:?string, documento?:?string, fecha:string, turno:int, items:list<array{cuenta:string, cantidad:float}>}  $datos
     * @return array{dual:int, filas:int}
     */
    public function registrar(array $datos, string $nick): array
    {
        if (! isset(ArmadorMovimiento::TIPOS[$datos['tipo'] ?? ''])) {
            throw new DomainException('Tipo de movimiento no permitido.');
        }
        $cantidades = self::sumarPorCuenta($datos['items'] ?? []);

        $documento = [
            'tipo' => $datos['tipo'],
            'detalle' => trim((string) ($datos['detalle'] ?? '')),
            'documento' => trim((string) ($datos['documento'] ?? '')),
            'fecha' => $datos['fecha'],
            'turno' => (int) $datos['turno'],
        ];
        $resta = ArmadorMovimiento::TIPOS[$documento['tipo']][1] > 0;

        return $this->registros->enTransaccion(function () use ($cantidades, $documento, $resta, $nick) {
            // Se bloquean en orden de cuenta para que dos documentos no se esperen entre sí.
            $cuentas = array_keys($cantidades);
            sort($cuentas, SORT_STRING);
            $encontrados = [];
            foreach ($cuentas as $cuenta) {
                $encontrados[$cuenta] = $this->productos->porCuenta((string) $cuenta)
                    ?? throw new DomainException("No existe el producto con cuenta $cuenta.");
            }

            $lineas = [];
            foreach ($cantidades as $cuenta => $cantidad) {
                $producto = $encontrados[$cuenta];
                if ($resta && $cantidad > (float) $producto['stock'] + 1e-9) {
                    throw StockInsuficiente::de($producto['descripcion']);
                }
                $lineas[] = ['cantidad' => $cantidad] + $producto;
            }

            $filas = ArmadorMovimiento::armar($documento, $lineas, $nick, fn () => $this->registros->siguienteNumero());
            foreach ($filas as $fila) {
                $this->registros->insertar($fila);
            }

            return ['dual' => $filas[0]['DUAL'], 'filas' => count($filas)];
        });
    }

    /**
     * Junta las cantidades del mismo producto, en el orden en que aparece por primera vez.
     *
     * @return array<string, float>
     */
    private static function sumarPorCuenta(array $items): array
    {
        if ($items === []) {
            throw new DomainException('Agrega al menos un producto.');
        }
        $cantidades = [];
        foreach ($items as $item) {
            $cuenta = (string) $item['cuenta'];
            $cantidad = (float) $item['cantidad'];
            if ($cantidad <= 0) {
                throw new DomainException("La cantidad de la cuenta $cuenta debe ser mayor que 0.");
            }
            $cantidades[$cuenta] = ($cantidades[$cuenta] ?? 0) + $cantidad;
        }

        return $cantidades;
    }
}
