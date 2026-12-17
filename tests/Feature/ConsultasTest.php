<?php

namespace Tests\Feature;

use Tests\TestCase;

class ConsultasTest extends TestCase
{
    public function test_buscar_ajinomen_picante_da_un_solo_producto(): void
    {
        $this->withSession(['nick' => 'ALMACEN', 'nombre' => 'Almacén de prueba', 'rol' => 'ALMACEN'])
            ->getJson('/datos/productos?almacen=20801&q='.urlencode('ajinomen;PICANTE'))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.descripcion', 'Ajinomen Gallina Picante 50g');
    }
}
