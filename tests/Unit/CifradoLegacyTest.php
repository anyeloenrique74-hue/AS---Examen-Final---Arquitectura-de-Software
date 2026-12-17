<?php

namespace Tests\Unit;

use App\Dominio\CifradoLegacy;
use PHPUnit\Framework\TestCase;

class CifradoLegacyTest extends TestCase
{
    public function test_cifra_almacen1_y_admin1(): void
    {
        $this->assertSame('6h76:L;j', CifradoLegacy::encriptar('almacen1'));
        $this->assertSame('6N70;j', CifradoLegacy::encriptar('admin1'));
    }

    public function test_cifrar_y_descifrar_los_79_caracteres_devuelve_el_original(): void
    {
        // Del '0' (48) al '~' (126)
        $texto = implode('', array_map('chr', range(48, 126)));
        $this->assertSame(79, strlen($texto));

        $this->assertSame($texto, CifradoLegacy::desencriptar(CifradoLegacy::encriptar($texto)));
    }

    public function test_un_espacio_o_un_punto_quedan_igual(): void
    {
        $this->assertSame(' ', CifradoLegacy::encriptar(' '));
        $this->assertSame('.', CifradoLegacy::encriptar('.'));
    }
}
