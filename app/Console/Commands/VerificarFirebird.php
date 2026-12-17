<?php

namespace App\Console\Commands;

use App\Infraestructura\Firebird\Conexion;
use Illuminate\Console\Command;
use Throwable;

/** Comprueba que la base Firebird tenga todo lo que necesita el sistema web. */
class VerificarFirebird extends Command
{
    protected $signature = 'inventario:verificar {--dual= : Muestra las filas de REGISTRO de ese documento (DUAL)}';

    protected $description = 'Verifica la conexión, las tablas, el trigger, el usuario ALMACEN y los almacenes en Firebird';

    public function handle(Conexion $conexion): int
    {
        try {
            $conexion->pdo();
        } catch (Throwable $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }

        $comprobaciones = [
            'Conexión a Firebird' => fn () => $conexion->fila('SELECT RDB$CHARACTER_SET_NAME AS CHARSET FROM RDB$DATABASE') !== null,
            'Tabla FBUSERSV4' => fn () => $this->existeTabla($conexion, 'FBUSERSV4'),
            'Tabla CUENTAS' => fn () => $this->existeTabla($conexion, 'CUENTAS'),
            'Tabla REGISTRO' => fn () => $this->existeTabla($conexion, 'REGISTRO'),
            'Generador GENNROREG' => fn () => $conexion->fila(
                "SELECT 1 AS SI FROM RDB\$GENERATORS WHERE RDB\$GENERATOR_NAME = 'GENNROREG'",
            ) !== null,
            'Trigger RECALCULO_R_INSERTAR activo' => fn () => $conexion->fila(
                "SELECT 1 AS SI FROM RDB\$TRIGGERS WHERE RDB\$TRIGGER_NAME = 'RECALCULO_R_INSERTAR'"
                ." AND RDB\$RELATION_NAME = 'REGISTRO' AND COALESCE(RDB\$TRIGGER_INACTIVE, 0) = 0",
            ) !== null,
            'Usuario ALMACEN con rol ALMACEN' => fn () => $conexion->fila(
                "SELECT 1 AS SI FROM FBUSERSV4 WHERE UPPER(NICK) = 'ALMACEN' AND UPPER(CATEGORIA) = 'ALMACEN'",
            ) !== null,
            'Almacén 20801 (Market Campo Verde)' => fn () => $this->existeAlmacen($conexion, '20801'),
            'Almacén 20802 (Almacén Secundario)' => fn () => $this->existeAlmacen($conexion, '20802'),
        ];

        $todoBien = true;
        $resultados = [];
        foreach ($comprobaciones as $nombre => $prueba) {
            try {
                $bien = (bool) $prueba();
                $detalle = $bien ? '' : $this->sugerencia($nombre);
            } catch (Throwable $error) {
                $bien = false;
                $detalle = $error->getMessage();
            }
            $todoBien = $todoBien && $bien;
            $resultados[] = [$bien ? 'OK' : 'FALLA', $nombre, $detalle];
        }
        $this->table(['Estado', 'Comprobación', 'Qué hacer'], $resultados);

        if ($this->option('dual') !== null) {
            $this->mostrarDual($conexion, (int) $this->option('dual'));
        }

        if (! $todoBien) {
            $this->error('La verificación tiene fallas.');

            return self::FAILURE;
        }
        $this->info('Firebird está listo para el sistema web.');

        return self::SUCCESS;
    }

    private function existeTabla(Conexion $conexion, string $tabla): bool
    {
        return $conexion->fila(
            'SELECT 1 AS SI FROM RDB$RELATIONS WHERE RDB$RELATION_NAME = ?',
            [$tabla],
        ) !== null;
    }

    private function existeAlmacen(Conexion $conexion, string $cuenta): bool
    {
        return $conexion->fila("SELECT 1 AS SI FROM CUENTAS WHERE LINK = ? AND ULINK = '208'", [$cuenta]) !== null;
    }

    private function sugerencia(string $comprobacion): string
    {
        return match (true) {
            str_contains($comprobacion, 'ALMACEN') => 'Ejecuta database/firebird/01_usuario_almacen.sql',
            str_contains($comprobacion, '20802') => 'Ejecuta database/firebird/02_segundo_almacen.sql',
            default => '¿Es la base STORE.FDB correcta?',
        };
    }

    private function mostrarDual(Conexion $conexion, int $dual): void
    {
        $filas = $conexion->filas(
            'SELECT NOREG, FECHA, ULINK, CANTIDAD, PC, MONTO, TIPO_SESION, NICK, DETALLE'
            .' FROM REGISTRO WHERE DUAL = ? ORDER BY NOREG',
            [$dual],
        );

        if ($filas === []) {
            $this->warn("No hay filas con DUAL = $dual.");

            return;
        }

        $this->info("Filas del documento DUAL = $dual:");
        $this->table(
            ['NOREG', 'FECHA', 'ULINK', 'CANTIDAD', 'PC', 'MONTO', 'TIPO_SESION', 'NICK', 'DETALLE'],
            array_map(fn (array $fila) => array_map(
                fn ($valor) => $valor === null ? 'NULL' : rtrim((string) $valor),
                $fila,
            ), $filas),
        );
    }
}
