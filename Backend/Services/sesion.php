<?php
// Conecta solicitudes HTTP de sesion con el servicio. POO: compone objetos (linea 15); la abstraccion por interfaz esta en SesionService.php (linea 19).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/SesionRepository.php';
require_once __DIR__ . '/SesionService.php';

// Método handleSesionService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleSesionService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new SesionService(new SesionRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        is_array($body) ? $body : null
    );
}
