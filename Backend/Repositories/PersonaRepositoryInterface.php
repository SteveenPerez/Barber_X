<?php
// Define las operaciones de datos de personas. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 14).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para clientes y barberos.
 */
interface PersonaRepositoryInterface
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function listar(string $tipo): array;

    // Método existeEmailEnCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnCategoria(string $tipo, string $email, ?int $excluirId = null): bool;

    // Método existeEmailEnOtraCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnOtraCategoria(string $tipo, string $email): bool;

    // Método tieneCuentaBarberoAutorizada: Implementa la operación tieneCuentaBarberoAutorizada dentro de esta clase.
    public function tieneCuentaBarberoAutorizada(int $idBarbero): bool;

    /**
     * @param array<string, mixed> $persona
     */
    public function crear(string $tipo, array $persona, string $passwordHash = ''): int;

    /**
     * @param array<string, mixed> $persona
     */
    public function actualizar(string $tipo, int $id, array $persona, string $passwordHash = ''): bool;

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(string $tipo, int $id): bool;

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(string $tipo, int $id): bool;

    // Método beginTransaction: Inicia una transacción para agrupar operaciones relacionadas.
    public function beginTransaction(): void;

    // Método commit: Implementa la operación commit dentro de esta clase.
    public function commit(): void;

    // Método rollBack: Revierte una transacción activa.
    public function rollBack(): void;

    // Método inTransaction: Indica si la conexión tiene una transacción activa.
    public function inTransaction(): bool;
}
