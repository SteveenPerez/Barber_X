<?php
// Define las operaciones de acceso a citas. POO: abstraccion mediante el contrato (interfaz linea 9, metodo linea 12).

declare(strict_types=1);

/**
 * Contrato de acceso a datos para citas y horarios.
 */
interface CitaRepositoryInterface
{
    // Método esBarberoAutorizado: Comprueba que el barbero esté autorizado y activo.
    public function esBarberoAutorizado(int $idBarbero): bool;

    // Método barberoActivo: Implementa la operación barberoActivo dentro de esta clase.
    public function barberoActivo(int $idBarbero): bool;

    // Método citaPropiaReprogramable: Implementa la operación citaPropiaReprogramable dentro de esta clase.
    public function citaPropiaReprogramable(int $idCita, int $idCliente): bool;

    /**
     * @return array<int, string>
     */
    public function obtenerHorasOcupadas(int $idBarbero, string $inicio, string $fin, ?int $excluirCitaId = null): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function listarPorRol(string $rol, int $idUsuario): array;

    // Método obtenerPrecioServicioActivo: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerPrecioServicioActivo(int $idServicio): ?string;

    // Método bloquearBarberoActivo: Implementa la operación bloquearBarberoActivo dentro de esta clase.
    public function bloquearBarberoActivo(int $idBarbero): bool;

    // Método existeTraslape: Comprueba si existe un registro que cumpla la condición.
    public function existeTraslape(int $idBarbero, string $inicio, string $fin, ?int $excluirCitaId = null): bool;

    // Método crearCita: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crearCita(int $idCliente, int $idBarbero, string $fechaHora, string $precio, ?string $notas): int;

    // Método asociarServicio: Implementa la operación asociarServicio dentro de esta clase.
    public function asociarServicio(int $idCita, int $idServicio, string $precio): void;

    /**
     * @return array<string, mixed>|null
     */
    public function obtenerCitaPropiaParaActualizar(int $idCita, int $idCliente): ?array;

    // Método cancelarCitaPropia: Implementa la operación cancelarCitaPropia dentro de esta clase.
    public function cancelarCitaPropia(int $idCita, int $idCliente): void;

    // Método reprogramarCitaPropia: Implementa la operación reprogramarCitaPropia dentro de esta clase.
    public function reprogramarCitaPropia(int $idCita, int $idCliente, int $idBarbero, string $fechaHora): void;

    // Método actualizarEstadoAdmin: Actualiza un registro existente con los datos proporcionados.
    public function actualizarEstadoAdmin(int $idCita, string $estadoDb): bool;

    // Método completarCitasVencidas: Marca automáticamente como completadas las citas cuya duración ya finalizó.
    public function completarCitasVencidas(): int;

    // Método existeCita: Comprueba si existe un registro que cumpla la condición.
    public function existeCita(int $idCita): bool;

    // Método beginTransaction: Inicia una transacción para agrupar operaciones relacionadas.
    public function beginTransaction(): void;

    // Método commit: Implementa la operación commit dentro de esta clase.
    public function commit(): void;

    // Método rollBack: Revierte una transacción activa.
    public function rollBack(): void;

    // Método inTransaction: Indica si la conexión tiene una transacción activa.
    public function inTransaction(): bool;
}
