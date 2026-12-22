<?php
// Contrato de acceso a datos para la recuperación segura de contraseñas.

declare(strict_types=1);

interface RecuperacionRepositoryInterface
{
    /**
     * @return array{tipo: string, id: int, email: string}|null
     */
    public function buscarCuentaPorEmail(string $email): ?array;

    public function contarEnviosUltimoMinuto(string $emailHash): int;

    public function contarEnviosUltimaHora(string $emailHash): int;

    public function registrarEnvio(string $emailHash): void;

    public function anularCodigosActivos(string $emailHash): void;

    public function crearCodigo(string $emailHash, string $tipoUsuario, int $idUsuario, string $codigoHash, string $expiraEn): int;

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerUltimoCodigoActivo(string $emailHash): ?array;

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerCodigoPorId(int $idCodigo): ?array;

    public function incrementarIntentos(int $idCodigo): int;

    public function anularCodigoPorId(int $idCodigo): void;

    public function marcarCodigoUsado(int $idCodigo): void;

    public function actualizarPasswordYVersion(string $tipoUsuario, int $idUsuario, string $passwordHash): void;

    public function beginTransaction(): void;

    public function commit(): void;

    public function rollBack(): void;

    public function inTransaction(): bool;
}
