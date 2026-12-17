<?php

namespace App\Infraestructura\Firebird;

use PDO;
use PDOException;
use RuntimeException;

/** Única conexión PDO a la base Firebird del sistema anterior. Se crea al primer uso. */
final class Conexion
{
    private ?PDO $pdo = null;

    private bool $enTransaccion = false;

    public function pdo(): PDO
    {
        if ($this->pdo !== null) {
            return $this->pdo;
        }

        if (! extension_loaded('pdo_firebird')) {
            throw new RuntimeException('Falta la extensión pdo_firebird: actívala en php.ini (extension=pdo_firebird) y reinicia el servidor.');
        }

        $config = (array) config('inventario.firebird');
        $dsn = (string) ($config['dsn'] ?? '');
        $clave = (string) ($config['clave'] ?? '');

        if ($dsn === '') {
            throw new RuntimeException('Falta FB_DSN en el archivo .env.');
        }

        try {
            $this->pdo = new PDO($dsn, (string) ($config['usuario'] ?? ''), $clave, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_CASE => PDO::CASE_UPPER,
            ]);
        } catch (PDOException $error) {
            // El mensaje nunca debe mostrar la clave.
            $motivo = $clave !== '' ? str_replace($clave, '****', $error->getMessage()) : $error->getMessage();

            throw new RuntimeException('No se pudo conectar a Firebird. Revisa FB_DSN, FB_USUARIO y FB_CLAVE en .env y que el servicio Firebird esté iniciado. Detalle: '.$motivo);
        }

        return $this->pdo;
    }

    /**
     * Abre una transacción. Con pdo_firebird hay que apagar el autocommit: si no, cada INSERT
     * se confirma solo y el ROLLBACK no deshace nada (comprobado con PHP 8.3 y Firebird 3).
     */
    public function iniciarTransaccion(): void
    {
        $pdo = $this->pdo();
        $pdo->setAttribute(PDO::ATTR_AUTOCOMMIT, false);
        $pdo->beginTransaction();
        $this->enTransaccion = true;
    }

    public function confirmar(): void
    {
        try {
            $this->pdo()->commit();
        } finally {
            $this->terminarTransaccion();
        }
    }

    public function deshacer(): void
    {
        try {
            $this->pdo()->rollBack();
        } finally {
            $this->terminarTransaccion();
        }
    }

    /** inTransaction() de pdo_firebird no es confiable con autocommit; se usa esta bandera. */
    public function enTransaccion(): bool
    {
        return $this->enTransaccion;
    }

    private function terminarTransaccion(): void
    {
        $this->enTransaccion = false;
        $this->pdo()->setAttribute(PDO::ATTR_AUTOCOMMIT, true);
    }

    /** Ejecuta una consulta con parámetros y devuelve todas las filas. */
    public function filas(string $sql, array $parametros = []): array
    {
        $sentencia = $this->pdo()->prepare($sql);
        $sentencia->execute($parametros);

        return $sentencia->fetchAll();
    }

    /** Ejecuta una consulta con parámetros y devuelve la primera fila, o null. */
    public function fila(string $sql, array $parametros = []): ?array
    {
        return $this->filas($sql, $parametros)[0] ?? null;
    }
}
