<?php
// Conecta solicitudes HTTP de servicios con el servicio. POO: compone objetos (linea 16); la abstraccion por interfaz esta en ServicioService.php (linea 19).

declare(strict_types=1);

// Capa: adaptador de compatibilidad que delega al servicio OOP de servicios.
require_once __DIR__ . '/../Repositories/ServicioRepository.php';
require_once __DIR__ . '/ServicioService.php';

// Método handleServiciosService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleServiciosService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new ServicioService(new ServicioRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        $_GET,
        is_array($body) ? $body : null
    );
}
