<?php
// Define las operaciones de acceso y registro. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 12).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para autenticación y registro de sesiones.
 */
interface SesionRepositoryInterface
{
    // Método esBarberoAutorizado: Comprueba que el barbero esté autorizado y activo.
    public function esBarberoAutorizado(int $idBarbero): bool;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarClientePorEmail(string $email): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarBarberoPorEmail(string $email): ?array;

    // Método actualizarPasswordHash: Actualiza un registro existente con los datos proporcionados.
    public function actualizarPasswordHash(string $tipo, int $id, string $hash): void;

    // Método obtenerSessionVersion: Consulta la versión vigente de sesión para invalidar sesiones antiguas.
    public function obtenerSessionVersion(string $tipo, int $id): ?int;

    // Método existeBarberoPorEmail: Comprueba si existe un registro que cumpla la condición.
    public function existeBarberoPorEmail(string $email): bool;

    /**
     * @return array<string, mixed>|null
     */
    public function buscarClienteParaRegistro(string $email): ?array;

    // Método actualizarClienteRegistro: Actualiza un registro existente con los datos proporcionados.
    public function actualizarClienteRegistro(int $id, string $nombre, string $apellido, string $telefono, string $hash): void;

    // Método crearClienteRegistro: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crearClienteRegistro(string $nombre, string $apellido, string $telefono, string $email, string $hash): int;

    // Método beginTransaction: Inicia una transacción para agrupar operaciones relacionadas.
    public function beginTransaction(): void;

    // Método commit: Implementa la operación commit dentro de esta clase.
    public function commit(): void;

    // Método rollBack: Revierte una transacción activa.
    public function rollBack(): void;

    // Método inTransaction: Indica si la conexión tiene una transacción activa.
    public function inTransaction(): bool;
}
