<?php

namespace Tests\Unit;

use App\Dominio\ArmadorTraslado;
use PHPUnit\Framework\TestCase;

class ArmadorTrasladoTest extends TestCase
{
    public function test_el_traslado_del_examen_es_igual_a_traslados_json(): void
    {
        $origen = [
            'cuenta' => '2080100000053', 'codigo' => '7754487002875', 'descripcion' => 'Ajinomen Gallina 50g',
            'unidad' => 'NIU', 'almacen' => '20801', 'pc' => 3.4, 'pu' => 4.5, 'stock' => 20.0,
        ];
        $destino = [
            'cuenta' => '2080100000054', 'codigo' => '7754487002882', 'descripcion' => 'Ajinomen Gallina Picante 50g',
            'unidad' => 'NIU', 'almacen' => '20801', 'pc' => 3.4, 'pu' => 4.5, 'stock' => 22.0,
        ];
        $siguiente = 642955;
        $numeros = function () use (&$siguiente): int {
            return $siguiente++;
        };

        $filas = ArmadorTraslado::armar(
            ['fecha' => '2026-12-16', 'cantidad_origen' => 2.0, 'cantidad_destino' => 2.0],
            $origen,
            $destino,
            'SYSDBA',
            $numeros,
        );

        $esperadas = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/docs/legacy/traslados.json'), true);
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
