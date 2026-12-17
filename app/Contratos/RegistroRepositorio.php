<?php

namespace App\Contratos;

interface RegistroRepositorio
{
    /** Ejecuta la tarea; si lanza una excepción, deshace todo y la vuelve a lanzar. */
    public function enTransaccion(callable $tarea): mixed;

    /** Siguiente NOREG. Cada llamada devuelve un número nuevo. */
    public function siguienteNumero(): int;

    /**
     * Inserta una fila en REGISTRO. Las claves son los nombres de las columnas, en mayúsculas.
     * No admite las columnas calculadas FECHADETALLE y UNIDADPRODUCTO.
     *
     * @param  array<string, mixed>  $fila
     */
    public function insertar(array $fila): void;

    /**
     * Filas entre dos fechas (AAAA-MM-DD), de la más reciente a la más antigua. Máximo 500.
     * Las claves son los nombres de las columnas, en mayúsculas.
     *
     * @return list<array<string, mixed>>
     */
    public function listar(string $desde, string $hasta): array;
}
