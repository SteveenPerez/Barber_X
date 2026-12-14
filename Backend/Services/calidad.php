<?php
// Conecta solicitudes de calidad con el servicio. POO: compone objetos (linea 15); la abstraccion por interfaz esta en CalidadService.php (linea 20).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/CalidadRepository.php';
require_once __DIR__ . '/CalidadService.php';

// Método handleCalidadService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleCalidadService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new CalidadService(new CalidadRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        $_GET,
        is_array($body) ? $body : null
    );
}
