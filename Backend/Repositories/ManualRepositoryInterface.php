<?php
// Define las operaciones de datos del manual. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 14).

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
