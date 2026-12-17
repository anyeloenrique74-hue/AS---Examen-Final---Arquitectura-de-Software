<?php

namespace App\Infraestructura\Memoria;

/** Datos de prueba con los mismos valores del examen. Se usan mientras no haya Firebird. */
final class BaseMemoria
{
    /** @var array{contador:int, usuarios:list<array>, almacenes:list<array>, productos:array<string, array>, registros:list<array>} */
    public array $datos;

    public function __construct(private readonly ?string $archivo = null)
    {
        $guardado = $archivo && is_file($archivo)
            ? json_decode((string) file_get_contents($archivo), true)
            : null;

        $this->datos = is_array($guardado) ? $guardado : self::iniciales();
    }

    public function guardar(): void
    {
        if ($this->archivo) {
            file_put_contents(
                $this->archivo,
                json_encode($this->datos, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_PRESERVE_ZERO_FRACTION),
                LOCK_EX,
            );
        }
    }

    private static function iniciales(): array
    {
        $productos = [];
        $lista = [
            // cuenta, código, descripción, costo, precio, stock
            ['2080100000005', '7401005914546', '220 Energy 330ml', 1.2, 2.5, 10.0],
            ['2080100000053', '7754487002875', 'Ajinomen Gallina 50g', 3.4, 4.5, 20.0],
            ['2080100000054', '7754487002882', 'Ajinomen Gallina Picante 50g', 3.4, 4.5, 22.0],
            ['2080200000005', '7401005914546', '220 Energy 330ml', 1.2, 2.5, 0.0],
            ['2080200000053', '7754487002875', 'Ajinomen Gallina 50g', 3.4, 4.5, 0.0],
            ['2080200000054', '7754487002882', 'Ajinomen Gallina Picante 50g', 3.4, 4.5, 0.0],
        ];
        foreach ($lista as [$cuenta, $codigo, $descripcion, $pc, $pu, $stock]) {
            $productos['c'.$cuenta] = [
                'cuenta' => $cuenta,
                'codigo' => $codigo,
                'descripcion' => $descripcion,
                'unidad' => 'NIU',
                'almacen' => substr($cuenta, 0, 5),
                'pc' => $pc,
                'pu' => $pu,
                'stock' => $stock,
            ];
        }

        return [
            // El siguiente número es 642952, el mismo DUAL de salidas.xlsx
            'contador' => 642951,
            // Claves sin cifrar: admin1, almacen1 y vende123
            'usuarios' => [
                ['nick' => 'ADMIN', 'categoria' => 'ADMIN', 'clave' => '6N70;j', 'nombre' => 'Administrador de prueba'],
                ['nick' => 'ALMACEN', 'categoria' => 'ALMACEN', 'clave' => '6h76:L;j', 'nombre' => 'Almacén de prueba'],
                ['nick' => 'VENDEDOR', 'categoria' => 'VENDEDOR', 'clave' => 'tL;NLjyJ', 'nombre' => 'Vendedor de prueba'],
            ],
            'almacenes' => [
                ['cuenta' => '20801', 'nombre' => 'Market Campo Verde'],
                ['cuenta' => '20802', 'nombre' => 'Almacén Secundario'],
            ],
            'productos' => $productos,
            'registros' => [],
        ];
    }
}
