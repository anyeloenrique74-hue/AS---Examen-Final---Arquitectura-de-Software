<?php

namespace Tests\Unit;

use App\Infraestructura\Firebird\AlmacenFirebird;
use App\Infraestructura\Firebird\Conexion;
use App\Infraestructura\Firebird\ProductoFirebird;
use App\Infraestructura\Firebird\RegistroFirebird;
use App\Infraestructura\Firebird\UsuarioFirebird;
use App\Infraestructura\Memoria\BaseMemoria;
use App\Infraestructura\Memoria\ProductoMemoria;
use InvalidArgumentException;
use PDO;
use PDOStatement;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;

/**
 * Prueba los repositorios Firebird sin un servidor Firebird: la conexión usa SQLite en memoria
 * y traduce lo propio de Firebird (FIRST, CONTAINING, WITH LOCK, GEN_ID, DATEADD).
 * Las sentencias quedan anotadas en $sql para revisar cómo se armaron.
 */
class FirebirdTest extends TestCase
{
    private Conexion $conexion;

    private PDO $pdo;

    protected function setUp(): void
    {
        $this->pdo = new class('sqlite::memory:') extends PDO
        {
            /** @var list<string> */
            public array $sql = [];

            public function prepare(string $query, array $options = []): PDOStatement|false
            {
                $this->sql[] = $query;
                $query = preg_replace('/^SELECT FIRST (\d+) (.*)$/s', 'SELECT $2 LIMIT $1', $query);
                $query = preg_replace('/(\w+) CONTAINING (?:CAST\(\? AS VARCHAR\(\d+\)\)|\?)/', "$1 LIKE '%' || ? || '%'", $query);
                $query = str_replace(' WITH LOCK', '', $query);
                $query = str_replace('DATEADD(1 DAY TO CAST(? AS DATE))', "date(?, '+1 day')", $query);
                $query = str_replace(
                    'SELECT GEN_ID(GENNROREG, 1) AS NUMERO FROM RDB$DATABASE',
                    'UPDATE GENNROREG SET VALOR = VALOR + 1 RETURNING VALOR AS NUMERO',
                    $query,
                );

                return parent::prepare($query, $options);
            }

            public function setAttribute(int $attribute, mixed $value): bool
            {
                // SQLite no maneja el autocommit como atributo; Firebird sí.
                return $attribute === PDO::ATTR_AUTOCOMMIT ?: parent::setAttribute($attribute, $value);
            }
        };
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->pdo->setAttribute(PDO::ATTR_CASE, PDO::CASE_UPPER);
        // Como pdo_firebird: los números llegan como texto.
        $this->pdo->setAttribute(PDO::ATTR_STRINGIFY_FETCHES, true);

        $this->crearTablas();

        $this->conexion = new Conexion;
        (new ReflectionProperty(Conexion::class, 'pdo'))->setValue($this->conexion, $this->pdo);
    }

    private function crearTablas(): void
    {
        $this->pdo->exec('CREATE TABLE FBUSERSV4 (NICK, CATEGORIA, CLAVE, NOMBRE)');
        $this->pdo->exec('CREATE TABLE CUENTAS (LINK, PRODUCTO, DETALLE, UNIDAD, ULINK, PC, PU, CANTIDAD)');
        // Sin tipos, para que SQLite guarde los valores tal como llegan.
        $this->pdo->exec('CREATE TABLE REGISTRO ('.implode(', ', RegistroFirebird::COLUMNAS).')');
        $this->pdo->exec('CREATE TABLE GENNROREG (VALOR)');
        $this->pdo->exec('INSERT INTO GENNROREG VALUES (642951)');

        // Firebird rellena con espacios los campos CHAR: los repositorios deben recortarlos.
        $this->pdo->exec("INSERT INTO FBUSERSV4 VALUES
            ('ADMIN', 'ADMIN', '6N70;j', 'Administrador de prueba'),
            ('ALMACEN', 'ALMACEN ', '6h76:L;j  ', 'Almacén de prueba   ')");
        $this->pdo->exec("INSERT INTO CUENTAS VALUES
            ('208', NULL, 'Almacenes', NULL, '2', 0, 0, NULL),
            ('20801', NULL, 'Market Campo Verde  ', NULL, '208', 0, 0, NULL),
            ('20802', NULL, 'Almacén Secundario', NULL, '208', 0, 0, NULL),
            ('593109', NULL, 'Mermas', NULL, '5931', 0, 0, NULL),
            ('2080100000005', '7401005914546', '220 Energy 330ml', 'NIU', '20801', 1.2, 2.5, 10),
            ('2080100000053', '7754487002875', 'Ajinomen Gallina 50g', 'NIU ', '20801', 3.4, 4.5, 20),
            ('2080100000054', '7754487002882', 'Ajinomen Gallina Picante 50g', 'NIU', '20801', 3.4, 4.5, 22),
            ('2080200000054', '7754487002882', 'Ajinomen Gallina Picante 50g', 'NIU', '20802', 3.4, 4.5, 0)");
    }

    private function contarRegistros(): int
    {
        return (int) $this->pdo->query('SELECT COUNT(*) FROM REGISTRO')->fetchColumn();
    }

    public function test_busca_el_usuario_sin_distinguir_mayusculas_y_recorta_espacios(): void
    {
        $usuarios = new UsuarioFirebird($this->conexion);

        $this->assertSame(
            ['nick' => 'ALMACEN', 'categoria' => 'ALMACEN', 'clave' => '6h76:L;j', 'nombre' => 'Almacén de prueba'],
            $usuarios->buscarPorNick('almacen'),
        );
        $this->assertNull($usuarios->buscarPorNick('NADIE'));
        $this->assertStringContainsString('UPPER(NICK) = UPPER(?)', end($this->pdo->sql));
    }

    public function test_lista_solo_los_almacenes_hijos_de_208(): void
    {
        $this->assertSame(
            [
                ['cuenta' => '20801', 'nombre' => 'Market Campo Verde'],
                ['cuenta' => '20802', 'nombre' => 'Almacén Secundario'],
            ],
            (new AlmacenFirebird($this->conexion))->listar(),
        );
    }

    public function test_buscar_ajinomen_picante_da_un_solo_producto_con_parametros(): void
    {
        $encontrados = (new ProductoFirebird($this->conexion))->buscar('20801', ['ajinomen', 'PICANTE']);

        $this->assertCount(1, $encontrados);
        $this->assertSame('2080100000054', $encontrados[0]['cuenta']);

        $sql = end($this->pdo->sql);
        $this->assertStringStartsWith('SELECT FIRST 100', $sql);
        $this->assertSame(2, substr_count($sql, 'DETALLE CONTAINING'));
        $this->assertStringNotContainsStringIgnoringCase('ajinomen', $sql, 'Las palabras deben ir como parámetros.');
    }

    public function test_el_producto_tiene_las_mismas_claves_y_tipos_que_en_memoria(): void
    {
        $memoria = (new ProductoMemoria(new BaseMemoria))->porCuenta('2080100000053');
        $firebird = (new ProductoFirebird($this->conexion))->porCuenta('2080100000053');

        $this->assertSame($memoria, $firebird);
        $this->assertNull((new ProductoFirebird($this->conexion))->porCuenta('999'));
    }

    public function test_por_cuenta_bloquea_la_fila_solo_dentro_de_una_transaccion(): void
    {
        $productos = new ProductoFirebird($this->conexion);

        $productos->porCuenta('2080100000005');
        $this->assertStringNotContainsString('WITH LOCK', end($this->pdo->sql));

        (new RegistroFirebird($this->conexion))->enTransaccion(fn () => $productos->porCuenta('2080100000005'));
        $this->assertStringEndsWith('WITH LOCK', end($this->pdo->sql));
    }

    public function test_el_siguiente_numero_sale_del_generador(): void
    {
        $registros = new RegistroFirebird($this->conexion);

        $this->assertSame(642952, $registros->siguienteNumero());
        $this->assertSame(642953, $registros->siguienteNumero());
        $this->assertStringNotContainsString('MAX(', implode(' ', $this->pdo->sql));
    }

    public function test_si_algo_falla_dentro_de_la_transaccion_no_se_guarda_nada(): void
    {
        $registros = new RegistroFirebird($this->conexion);

        try {
            $registros->enTransaccion(function () use ($registros) {
                $registros->insertar(['NOREG' => 1, 'ULINK' => '2080100000005', 'CANTIDAD' => -4]);

                throw new RuntimeException('falla');
            });
            $this->fail('La excepción debía volver a lanzarse.');
        } catch (RuntimeException $error) {
            $this->assertSame('falla', $error->getMessage());
        }

        $this->assertSame(0, $this->contarRegistros());
        $this->assertFalse($this->conexion->enTransaccion());
    }

    public function test_rechaza_columnas_calculadas_o_desconocidas(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RegistroFirebird($this->conexion))->insertar(['NOREG' => 1, 'ULINK' => '20801', 'FECHADETALLE' => 'x']);
    }

    public function test_exige_noreg_y_ulink(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new RegistroFirebird($this->conexion))->insertar(['NOREG' => 1]);
    }

    public function test_los_decimales_pequenos_no_van_en_notacion_cientifica(): void
    {
        (new RegistroFirebird($this->conexion))->insertar(['NOREG' => 1, 'ULINK' => '20801', 'PC' => 0.00001]);

        $this->assertSame('0.00001', $this->pdo->query('SELECT PC FROM REGISTRO')->fetchColumn());
    }

    public function test_guardar_y_listar_las_filas_de_salidas_json_las_devuelve_iguales(): void
    {
        $esperadas = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/docs/legacy/salidas.json'), true);
        $registros = new RegistroFirebird($this->conexion);

        $registros->enTransaccion(function () use ($registros, $esperadas) {
            foreach ($esperadas as $fila) {
                unset($fila['FECHADETALLE'], $fila['UNIDADPRODUCTO']);
                $registros->insertar($fila);
            }
        });

        $listadas = $registros->listar('2026-12-16', '2026-12-16');
        $this->assertSame([642954, 642953], array_column($listadas, 'NOREG'), 'Deben venir de la más reciente a la más antigua.');
        $this->assertSame([], $registros->listar('2026-12-17', '2026-12-31'));

        foreach (array_reverse($listadas) as $i => $fila) {
            $this->assertIsInt($fila['NOREG']);
            $this->assertIsFloat($fila['CANTIDAD']);
            foreach ($esperadas[$i] as $columna => $valor) {
                if (in_array($columna, ['FECHADETALLE', 'UNIDADPRODUCTO'], true)) {
                    continue;
                }
                $this->assertSame(
                    self::normalizar($valor),
                    self::normalizar($fila[$columna]),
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
