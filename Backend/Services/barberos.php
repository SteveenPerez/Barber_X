<?php

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/BarberoRepository.php';
require_once __DIR__ . '/BarberoService.php';

// Método handleBarberosService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleBarberosService(): void
{
    $service = new BarberoService(new BarberoRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null
    );
}
