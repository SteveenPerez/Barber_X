<?php
// Conecta solicitudes HTTP de citas con el servicio. POO: compone objetos (linea 15); la abstraccion por interfaz esta en CitaService.php (linea 19).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/CitaRepository.php';
require_once __DIR__ . '/CitaService.php';

// Método handleCitasService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleCitasService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new CitaService(new CitaRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        $_GET,
        is_array($body) ? $body : null
    );
}
