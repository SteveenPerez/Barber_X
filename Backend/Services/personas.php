<?php
// Conecta solicitudes HTTP de personas con el servicio. POO: compone objetos (linea 15); la abstraccion por interfaz esta en PersonaService.php (linea 19).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/PersonaRepository.php';
require_once __DIR__ . '/PersonaService.php';

// Método handlePersonasService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handlePersonasService(): void
{
    $rawBody = file_get_contents('php://input');
    $body = is_string($rawBody) && $rawBody !== '' ? json_decode($rawBody, true) : null;

    $service = new PersonaService(new PersonaRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        $_GET,
        is_array($body) ? $body : null
    );
}
