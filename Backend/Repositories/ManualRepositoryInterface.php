<?php

declare(strict_types=1);

/**
 * Contrato de acceso a datos para el manual de usuario.
 */
interface ManualRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function obtener(): ?array;

    // Método guardar: Implementa la operación guardar dentro de esta clase.
    public function guardar(string $titulo, string $contenido): void;

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(): void;
}
