<?php

namespace Tests\Feature;

use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use Tests\TestCase;

class MovimientoTest extends TestCase
{
    private const ALMACEN = ['nick' => 'ALMACEN', 'nombre' => 'Almacén de prueba', 'rol' => 'ALMACEN'];

    private const SALIDA_DEL_EXAMEN = [
        'tipo' => 'Merma', 'detalle' => 'POR CONTEO EN PRODUCTOS', 'documento' => '123456',
        'fecha' => '2026-12-16', 'turno' => 0,
        'items' => [['cuenta' => '2080100000005', 'cantidad' => 4]],
    ];

    /** @return list<array<string, mixed>> Filas guardadas, de la primera a la última */
    private function filasGuardadas(): array
    {
        $filas = app(RegistroRepositorio::class)->listar('2000-01-01', '2100-12-31');
        usort($filas, fn (array $a, array $b) => $a['NOREG'] <=> $b['NOREG']);

        return $filas;
    }

    private function stock(string $cuenta): float
    {
        return app(ProductoRepositorio::class)->porCuenta($cuenta)['stock'];
    }

    public function test_la_salida_del_examen_con_sysdba_es_igual_a_salidas_json(): void
    {
        $this->withSession(['nick' => 'SYSDBA', 'nombre' => 'SYSDBA', 'rol' => 'ADMIN'])
            ->postJson('/datos/movimientos', self::SALIDA_DEL_EXAMEN)
            ->assertCreated()
            ->assertJson(['dual' => 642952, 'filas' => 2]);

        $esperadas = json_decode((string) file_get_contents(base_path('docs/legacy/salidas.json')), true);
        $filas = $this->filasGuardadas();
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

    public function test_una_entrada_sube_el_stock(): void
    {
        $this->withSession(self::ALMACEN)
            ->postJson('/datos/movimientos', [
                'tipo' => 'Sobrantes', 'detalle' => '', 'documento' => '', 'fecha' => '2026-12-16', 'turno' => 0,
                'items' => [['cuenta' => '2080100000005', 'cantidad' => 14]],
            ])
            ->assertCreated();

        $this->assertEquals(24, $this->stock('2080100000005'));
    }

    public function test_una_salida_mayor_que_el_stock_no_guarda_nada(): void
    {
        $this->withSession(self::ALMACEN)
            ->postJson('/datos/movimientos', ['items' => [['cuenta' => '2080100000005', 'cantidad' => 11]]] + self::SALIDA_DEL_EXAMEN)
            ->assertUnprocessable();

        $this->assertSame([], $this->filasGuardadas());
        $this->assertEquals(10, $this->stock('2080100000005'));
    }

    public function test_el_mismo_producto_repetido_hasta_superar_el_stock_no_guarda_nada(): void
    {
        $items = [['cuenta' => '2080100000005', 'cantidad' => 6], ['cuenta' => '2080100000005', 'cantidad' => 6]];

        $this->withSession(self::ALMACEN)
            ->postJson('/datos/movimientos', ['items' => $items] + self::SALIDA_DEL_EXAMEN)
            ->assertUnprocessable();

        $this->assertSame([], $this->filasGuardadas());
        $this->assertEquals(10, $this->stock('2080100000005'));
    }

    public function test_se_ignoran_el_nick_y_el_precio_enviados_desde_el_navegador(): void
    {
        $datos = self::SALIDA_DEL_EXAMEN;
        $datos['nick'] = 'OTRO';
        $datos['items'][0] += ['pc' => 999, 'pu' => 999, 'precio' => 999];

        $this->withSession(self::ALMACEN)->postJson('/datos/movimientos', $datos)->assertCreated();

        foreach ($this->filasGuardadas() as $fila) {
            $this->assertSame('ALMACEN', $fila['NICK']);
            $this->assertEquals(1.2, $fila['PC']);
            $this->assertEquals(4.8, abs($fila['MONTO']));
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
