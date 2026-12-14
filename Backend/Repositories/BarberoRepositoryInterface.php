<?php
// Define las operaciones del repositorio de barberos. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 14).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para los barberos de BARBER X.
 */
interface BarberoRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarActivos(): array;
}
