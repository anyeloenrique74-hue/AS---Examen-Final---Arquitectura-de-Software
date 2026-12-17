<?php

namespace App\Infraestructura\Memoria;

use App\Contratos\ProductoRepositorio;

final class ProductoMemoria implements ProductoRepositorio
{
    public function __construct(private readonly BaseMemoria $base) {}

    public function buscar(string $almacen, array $palabras): array
    {
        $encontrados = array_filter(
            $this->base->datos['productos'],
            function (array $producto) use ($almacen, $palabras): bool {
                if ($producto['almacen'] !== $almacen) {
                    return false;
                }
                foreach ($palabras as $palabra) {
                    if (mb_stripos($producto['descripcion'].' '.$producto['codigo'], $palabra) === false) {
                        return false;
                    }
                }

                return true;
            },
        );

        return array_slice(array_values($encontrados), 0, 100);
    }

    public function porCuenta(string $cuenta): ?array
    {
        return $this->base->datos['productos']['c'.$cuenta] ?? null;
    }
}
