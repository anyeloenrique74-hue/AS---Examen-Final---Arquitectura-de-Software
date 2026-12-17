<?php

namespace Tests\Feature;

use App\Contratos\ProductoRepositorio;
use App\Contratos\RegistroRepositorio;
use InvalidArgumentException;
use RuntimeException;
use Tests\TestCase;

/** Comprueba la base común. Debe seguir pasando cuando cada uno suba su parte. */
class BaseTest extends TestCase
{
    private const ADMIN = ['nick' => 'ADMIN', 'nombre' => 'Prueba', 'rol' => 'ADMIN'];

    public function test_la_pagina_de_inicio_abre(): void
    {
        $this->withSession(self::ADMIN)->get('/')->assertOk();
    }

    public function test_el_buscador_exige_todas_las_palabras(): void
    {
        $this->withSession(self::ADMIN)
            ->getJson('/datos/productos?almacen=20801&q='.urlencode('ajinomen; PICANTE'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.cuenta', '2080100000054');
    }

    public function test_lista_los_dos_almacenes(): void
    {
        $this->withSession(self::ADMIN)->getJson('/datos/almacenes')->assertOk()->assertJsonCount(2);
    }

    public function test_insertar_mueve_el_stock(): void
    {
        $registros = app(RegistroRepositorio::class);
        $registros->insertar(['NOREG' => $registros->siguienteNumero(), 'ULINK' => '2080100000005', 'CANTIDAD' => -4]);

        $this->assertEquals(6, app(ProductoRepositorio::class)->porCuenta('2080100000005')['stock']);
    }

    public function test_si_algo_falla_no_se_guarda_nada(): void
    {
        $registros = app(RegistroRepositorio::class);

        try {
            $registros->enTransaccion(function () use ($registros) {
                $registros->insertar(['NOREG' => $registros->siguienteNumero(), 'ULINK' => '2080100000005', 'CANTIDAD' => -4]);

                throw new RuntimeException('falla');
            });
        } catch (RuntimeException) {
        }

        $this->assertEquals(10, app(ProductoRepositorio::class)->porCuenta('2080100000005')['stock']);
    }

    public function test_rechaza_columnas_calculadas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        app(RegistroRepositorio::class)->insertar(['NOREG' => 1, 'ULINK' => '20801', 'FECHADETALLE' => 'x']);
    }
}
