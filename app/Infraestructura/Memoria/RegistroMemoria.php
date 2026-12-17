<?php

namespace App\Infraestructura\Memoria;

use App\Contratos\RegistroRepositorio;
use InvalidArgumentException;
use Throwable;

/** Imita a Firebird: rechaza columnas inválidas y recalcula el stock como el trigger. */
final class RegistroMemoria implements RegistroRepositorio
{
    private const COLUMNAS = [
        'NOREG', 'FECHA', 'DETALLE', 'UNIDAD', 'PRODUCTO', 'CALCULO', 'CANCELADO', 'RESTO', 'TURNO',
        'TIPO_SESION', 'NICK', 'CODIGO_VENDEDOR', 'RESPONSABLE', 'ULINK', 'DUAL', 'CANTIDAD', 'PC', 'PV',
        'MONTO', 'NUMOP', 'IGV', 'PU', 'SUBTOTAL', 'PUNTOVENTA', 'VVUNIT', 'VVITEM', 'TIPOAFECTACION',
        'ITEM', 'TIPOOPERACION', 'PU_OR', 'ESPRODUCTO', 'DNIATIENDE', 'DNIMEDICO', 'PAGOXORDENAR',
        'PAGOXATENDER', 'RCPNUMOP', 'REFERENCIA', 'CODIGOSUNAT', 'MULTIPLO', 'PESO', 'PMAYOR',
    ];

    public function __construct(private readonly BaseMemoria $base) {}

    public function enTransaccion(callable $tarea): mixed
    {
        $antes = $this->base->datos;

        try {
            $resultado = $tarea();
        } catch (Throwable $error) {
            // Como en Firebird, los números ya entregados no se recuperan.
            $antes['contador'] = $this->base->datos['contador'];
            $this->base->datos = $antes;

            throw $error;
        }
        $this->base->guardar();

        return $resultado;
    }

    public function siguienteNumero(): int
    {
        return ++$this->base->datos['contador'];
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
        foreach ($this->base->datos['registros'] as $registro) {
            if ($registro['NOREG'] === $fila['NOREG']) {
                throw new InvalidArgumentException("El NOREG {$fila['NOREG']} ya existe.");
            }
        }

        $this->base->datos['registros'][] = $fila + array_fill_keys(self::COLUMNAS, null);

        $clave = 'c'.$fila['ULINK'];
        if (isset($fila['CANTIDAD'], $this->base->datos['productos'][$clave])) {
            $this->base->datos['productos'][$clave]['stock'] += $fila['CANTIDAD'];
        }
    }

    public function listar(string $desde, string $hasta): array
    {
        $filas = array_filter(
            $this->base->datos['registros'],
            fn (array $fila) => $fila['FECHA'] >= $desde && $fila['FECHA'] <= $hasta,
        );
        usort($filas, fn (array $a, array $b) => $b['NOREG'] <=> $a['NOREG']);

        return array_slice($filas, 0, 500);
    }
}
