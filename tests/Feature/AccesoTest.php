<?php

namespace Tests\Feature;

use Tests\TestCase;

class AccesoTest extends TestCase
{
    public function test_entra_con_la_clave_correcta(): void
    {
        $this->post('/login', ['nick' => 'ADMIN', 'clave' => 'admin1'])->assertRedirect();

        $this->assertSame('ADMIN', session('nick'));
        $this->assertSame('ADMIN', session('rol'));
    }

    public function test_no_entra_con_la_clave_incorrecta(): void
    {
        $this->followingRedirects()
            ->post('/login', ['nick' => 'ADMIN', 'clave' => 'otra'])
            ->assertSee('Usuario o clave incorrectos');

        $this->assertNull(session('rol'));
    }

    public function test_no_entra_como_vendedor(): void
    {
        $this->followingRedirects()
            ->post('/login', ['nick' => 'VENDEDOR', 'clave' => 'vende123'])
            ->assertSee('Tu usuario no tiene acceso al sistema web');

        $this->assertNull(session('rol'));
    }

    public function test_almacen_no_abre_el_reporte_pero_si_los_traslados(): void
    {
        $almacen = ['nick' => 'ALMACEN', 'nombre' => 'Almacén de prueba', 'rol' => 'ALMACEN'];

        $this->withSession($almacen)->get('/reportes/movimientos')->assertForbidden();
        $this->withSession($almacen)->get('/traslados')->assertOk();
    }
}
