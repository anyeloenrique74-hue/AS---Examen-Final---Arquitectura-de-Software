<?php

namespace App\Infraestructura\Firebird;

use App\Contratos\RegistroRepositorio;
use InvalidArgumentException;
use Throwable;

/** Escribe en REGISTRO. El stock lo recalcula el trigger RECALCULO_R_INSERTAR, nunca este código. */
final class RegistroFirebird implements RegistroRepositorio
{
    /** Columnas que se pueden insertar. FECHADETALLE y UNIDADPRODUCTO son calculadas. */
    public const COLUMNAS = [
        'NOREG', 'FECHA', 'DETALLE', 'UNIDAD', 'PRODUCTO', 'CALCULO', 'CANCELADO', 'RESTO', 'TURNO',
        'TIPO_SESION', 'NICK', 'CODIGO_VENDEDOR', 'RESPONSABLE', 'ULINK', 'DUAL', 'CANTIDAD', 'PC', 'PV',
        'MONTO', 'NUMOP', 'IGV', 'PU', 'SUBTOTAL', 'PUNTOVENTA', 'VVUNIT', 'VVITEM', 'TIPOAFECTACION',
        'ITEM', 'TIPOOPERACION', 'PU_OR', 'ESPRODUCTO', 'DNIATIENDE', 'DNIMEDICO', 'PAGOXORDENAR',
        'PAGOXATENDER', 'RCPNUMOP', 'REFERENCIA', 'CODIGOSUNAT', 'MULTIPLO', 'PESO', 'PMAYOR',
    ];

    private const ENTEROS = ['NOREG', 'DUAL'];

    private const DECIMALES = [
        'CALCULO', 'CANCELADO', 'RESTO', 'TURNO', 'TIPO_SESION', 'CANTIDAD', 'PC', 'PV', 'MONTO', 'IGV',
        'PU', 'SUBTOTAL', 'VVUNIT', 'VVITEM', 'ITEM', 'PU_OR', 'ESPRODUCTO', 'MULTIPLO', 'PESO', 'PMAYOR',
    ];

    public function __construct(private readonly Conexion $conexion) {}

    public function enTransaccion(callable $tarea): mixed
    {
        // Si ya hay una transacción abierta, la tarea forma parte de ella.
        if ($this->conexion->enTransaccion()) {
            return $tarea();
        }

        $this->conexion->iniciarTransaccion();
        try {
            $resultado = $tarea();
        } catch (Throwable $error) {
            $this->conexion->deshacer();

            throw $error;
        }
        $this->conexion->confirmar();

        return $resultado;
    }

    public function siguienteNumero(): int
    {
        // El generador nunca repite números, aunque la transacción se deshaga.
        $fila = $this->conexion->fila('SELECT GEN_ID(GENNROREG, 1) AS NUMERO FROM RDB$DATABASE');

        return (int) $fila['NUMERO'];
    }

    public function insertar(array $fila): void
    {
        $sobrantes = array_diff(array_keys($fila), self::COLUMNAS);
        if ($sobrantes !== []) {
            throw new InvalidArgumentException('Columnas que no se pueden insertar en REGISTRO: '.implode(', ', $sobrantes));
        }
        foreach (['NOREG', 'ULINK'] as $obligatoria) {
            if (! isset($fila[$obligatoria])) {
                throw new InvalidArgumentException("Falta $obligatoria en la fila de REGISTRO.");
            }
        }

        $columnas = array_keys($fila);
        $sql = 'INSERT INTO REGISTRO ('.implode(', ', $columnas).') VALUES ('
            .implode(', ', array_fill(0, count($columnas), '?')).')';

        $sentencia = $this->conexion->pdo()->prepare($sql);
        $sentencia->execute(array_map(
            fn ($valor) => is_float($valor) ? self::decimal($valor) : $valor,
            array_values($fila),
        ));
    }

    public function listar(string $desde, string $hasta): array
    {
        $sql = 'SELECT FIRST 500 '.implode(', ', self::COLUMNAS).' FROM REGISTRO'
            .' WHERE FECHA >= ? AND FECHA < DATEADD(1 DAY TO CAST(? AS DATE))'
            .' ORDER BY NOREG DESC';

        return array_map(self::aFila(...), $this->conexion->filas($sql, [$desde, $hasta]));
    }

    /** PDO entrega los números como texto: se convierten a int o float, como en Memoria. */
    private static function aFila(array $fila): array
    {
        foreach ($fila as $columna => $valor) {
            if ($valor === null) {
                continue;
            }
            if (in_array($columna, self::ENTEROS, true)) {
                $fila[$columna] = (int) $valor;
            } elseif (in_array($columna, self::DECIMALES, true)) {
                $fila[$columna] = (float) $valor;
            } elseif ($columna === 'FECHA') {
                $fila[$columna] = substr((string) $valor, 0, 10);
            } else {
                $fila[$columna] = rtrim((string) $valor);
            }
        }

        return $fila;
    }

    /** Evita la notación científica (1.0E-5) que Firebird no acepta como número. */
    private static function decimal(float $valor): string
    {
        return rtrim(rtrim(number_format($valor, 6, '.', ''), '0'), '.') ?: '0';
    }
}
