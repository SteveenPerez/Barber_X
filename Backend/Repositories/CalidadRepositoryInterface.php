<?php
// Define las operaciones de reportes de calidad. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 14).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para registros de calidad.
 */
interface CalidadRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarRegistros(): array;

    /**
     * @return array<string, int>
     */
    public function obtenerResumen(): array;

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int;

    // Método actualizarEstado: Actualiza un registro existente con los datos proporcionados.
    public function actualizarEstado(int $id, string $estado): bool;

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool;
}
