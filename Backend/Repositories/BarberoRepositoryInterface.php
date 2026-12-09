<?php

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
