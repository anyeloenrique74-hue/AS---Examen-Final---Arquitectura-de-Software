<?php

namespace Tests\Unit;

use App\Dominio\ArmadorMovimiento;
use PHPUnit\Framework\TestCase;

class ArmadorMovimientoTest extends TestCase
{
    private const ENERGY = [
        'cuenta' => '2080100000005', 'codigo' => '7401005914546', 'descripcion' => '220 Energy 330ml',
        'unidad' => 'NIU', 'almacen' => '20801', 'pc' => 1.2, 'pu' => 2.5, 'stock' => 10.0,
    ];

    private const GALLINA = [
        'cuenta' => '2080100000053', 'codigo' => '7754487002875', 'descripcion' => 'Ajinomen Gallina 50g',
        'unidad' => 'NIU', 'almacen' => '20801', 'pc' => 3.4, 'pu' => 4.5, 'stock' => 20.0,
    ];

    private const PICANTE = [
        'cuenta' => '2080100000054', 'codigo' => '7754487002882', 'descripcion' => 'Ajinomen Gallina Picante 50g',
        'unidad' => 'NIU', 'almacen' => '20801', 'pc' => 3.4, 'pu' => 4.5, 'stock' => 22.0,
    ];

    /** Imita al generador de Firebird: cada llamada da el siguiente número. */
    private static function numerosDesde(int $siguiente): callable
    {
        return function () use (&$siguiente): int {
            return $siguiente++;
        };
    }

    public function test_la_salida_del_examen_es_igual_a_salidas_json(): void
    {
        $documento = [
            'tipo' => 'Merma', 'detalle' => 'POR CONTEO EN PRODUCTOS', 'documento' => '123456',
            'fecha' => '2026-12-16', 'turno' => 0,
        ];

        $filas = ArmadorMovimiento::armar(
            $documento,
            [self::ENERGY + ['cantidad' => 4]],
            'SYSDBA',
            self::numerosDesde(642952),
        );

        $esperadas = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/docs/legacy/salidas.json'), true);
        $this->assertCount(count($esperadas), $filas);

        foreach ($esperadas as $i => $esperada) {
            foreach ($esperada as $columna => $valor) {
                // Firebird calcula estas dos columnas
                if (in_array($columna, ['FECHADETALLE', 'UNIDADPRODUCTO'], true)) {
                    continue;
                }
                $this->assertSame(
                    self::normalizar($valor),
                    self::normalizar($filas[$i][$columna] ?? null),
                    'Fila '.($i + 1).", columna $columna",
                );
            }
        }
    }

    public function test_una_salida_con_3_productos_da_6_filas_con_el_mismo_dual(): void
    {
        $documento = ['tipo' => 'Salidas', 'detalle' => '', 'documento' => '', 'fecha' => '2026-12-16', 'turno' => 0];
        $productos = [
            self::ENERGY + ['cantidad' => 1],
            self::GALLINA + ['cantidad' => 2],
            self::PICANTE + ['cantidad' => 3],
        ];

        $filas = ArmadorMovimiento::armar($documento, $productos, 'ADMIN', self::numerosDesde(700000));

        $this->assertCount(6, $filas);
        $this->assertSame([700000], array_values(array_unique(array_column($filas, 'DUAL'))));
        $this->assertEquals(range(700001, 700006), array_column($filas, 'NOREG'));

        // Primero las 3 filas de la cuenta que explica el movimiento, luego las de los productos en el mismo orden
        $this->assertEquals(
            ['5932', '5932', '5932', '2080100000005', '2080100000053', '2080100000054'],
            array_column($filas, 'ULINK'),
        );
    }

    /** Trata "" y null como iguales, y 4 y 4.0 como el mismo número. */
    private static function normalizar(mixed $valor): mixed
    {
        return match (true) {
            $valor === '' => null,
            is_int($valor), is_float($valor) => round((float) $valor, 6),
            default => $valor,
        };
    }
}
