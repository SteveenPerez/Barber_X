<?php
// Define las operaciones de datos del video. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 14).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para el video tutorial.
 */
interface VideoRepositoryInterface
{
    /**
     * @return array<string, mixed>|null
     */
    public function obtener(): ?array;

    // Método obtenerArchivoActual: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerArchivoActual(): ?string;

    // Método guardar: Implementa la operación guardar dentro de esta clase.
    public function guardar(string $titulo, string $descripcion, ?string $archivo): void;

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(): void;
}
