<?php
// Define las operaciones del catalogo de servicios. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 12).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para el catálogo de servicios de BARBER X.
 */
interface ServicioRepositoryInterface
{
    // Método esBarberoAutorizado: Comprueba que el barbero esté autorizado y activo.
    public function esBarberoAutorizado(int $idBarbero): bool;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(bool $soloActivos): array;

    // Método existeNombre: Comprueba si existe un registro que cumpla la condición.
    public function existeNombre(string $nombre, ?int $excluirId = null): bool;

    /**
     * @param array<string, mixed> $datos
     */
    public function crear(array $datos): int;

    /**
     * @param array<string, mixed> $datos
     */
    public function actualizar(int $id, array $datos): bool;

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool;
}
