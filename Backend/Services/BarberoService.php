<?php
// Consulta barberos activos y responde solicitudes. POO: encapsulamiento del repositorio privado (linea 14) y abstraccion por interfaz (constructor linea 17).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/BarberoRepositoryInterface.php';

/**
 * Servicio de negocio para consultar barberos activos.
 */
final class BarberoService
{
    private BarberoRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(BarberoRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed>|null $usuarioSesion
     */
    public function handle(string $metodo, ?array $usuarioSesion): void
    {
        if (!is_array($usuarioSesion)) {
            $this->responder(401, ['error' => 'Inicia sesión para consultar los barberos.']);
        }

        if ($metodo !== 'GET') {
            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET']);
        }

        try {
            $this->responder(200, $this->repository->listarActivos());
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Consulta de barberos', 'Error al consultar barberos disponibles en BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible cargar los barberos disponibles.']);
        }
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, string> $headers
     */
    private function responder(int $estado, array $datos, array $headers = []): void
    {
        throw new ApiResponseException($estado, $datos, $headers);
    }
}
