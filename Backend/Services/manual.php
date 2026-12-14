<?php
// Conecta solicitudes HTTP del manual con el servicio. POO: compone objetos (linea 15); la abstraccion por interfaz esta en ManualService.php (linea 17).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/ManualRepository.php';
require_once __DIR__ . '/ManualService.php';

// Método handleManualService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleManualService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new ManualService(new ManualRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        is_array($body) ? $body : null
    );
}
