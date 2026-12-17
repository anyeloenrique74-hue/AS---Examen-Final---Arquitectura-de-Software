<?php

namespace Tests\Feature;

use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use Tests\TestCase;

class TrasladoTest extends TestCase
{
    private const SYSDBA = ['nick' => 'SYSDBA', 'nombre' => 'SYSDBA', 'rol' => 'ADMIN'];

    private const ALMACEN = ['nick' => 'ALMACEN', 'nombre' => 'Almacén de prueba', 'rol' => 'ALMACEN'];

    private function stock(string $cuenta): float
    {
        return app(ProductoRepositorio::class)->porCuenta($cuenta)['stock'];
    }

    public function test_el_traslado_del_examen_despues_de_la_salida_es_igual_a_traslados_json(): void
    {
        // La salida del examen va primero, para que NOREG y DUAL coincidan con el Excel
        $this->withSession(self::SYSDBA)->postJson('/datos/movimientos', [
            'tipo' => 'Merma', 'detalle' => 'POR CONTEO EN PRODUCTOS', 'documento' => '123456',
            'fecha' => '2026-12-16', 'turno' => 0,
            'items' => [['cuenta' => '2080100000005', 'cantidad' => 4]],
        ])->assertCreated();

        $this->withSession(self::SYSDBA)
            ->postJson('/datos/traslados', [
                'cuenta_origen' => '2080100000053', 'cantidad_origen' => 2,
                'cuenta_destino' => '2080100000054', 'cantidad_destino' => 2, 'fecha' => '2026-12-16',
            ])
            ->assertCreated()
            ->assertJson(['dual' => 642955, 'filas' => 3]);

        $esperadas = json_decode((string) file_get_contents(base_path('docs/legacy/traslados.json')), true);
        $filas = array_values(array_filter(
            app(RegistroRepositorio::class)->listar('2000-01-01', '2100-12-31'),
            fn (array $fila) => $fila['DUAL'] == 642955,
        ));
        usort($filas, fn (array $a, array $b) => $a['NOREG'] <=> $b['NOREG']);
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

    public function test_un_traslado_de_20801_a_20802_resta_en_uno_y_suma_en_el_otro(): void
    {
        $this->withSession(self::ALMACEN)
            ->postJson('/datos/traslados', [
                'cuenta_origen' => '2080100000005', 'cantidad_origen' => 3,
                'cuenta_destino' => '2080200000005', 'cantidad_destino' => 3, 'fecha' => '2026-12-16',
            ])
            ->assertCreated();

        $this->assertEquals(7, $this->stock('2080100000005'));
        $this->assertEquals(3, $this->stock('2080200000005'));
    }

    public function test_se_ignoran_el_nick_y_el_precio_enviados_desde_el_navegador(): void
    {
        $this->withSession(self::ALMACEN)
            ->postJson('/datos/traslados', [
                'cuenta_origen' => '2080100000053', 'cantidad_origen' => 2,
                'cuenta_destino' => '2080100000054', 'cantidad_destino' => 2, 'fecha' => '2026-12-16',
                'nick' => 'OTRO', 'pc' => 999, 'pu' => 999, 'precio' => 999,
            ])
            ->assertCreated();

        foreach (app(RegistroRepositorio::class)->listar('2000-01-01', '2100-12-31') as $fila) {
            $this->assertSame('ALMACEN', $fila['NICK']);
            $this->assertEquals(3.4, $fila['PC']);
            $this->assertEquals(4.5, $fila['PU']);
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
