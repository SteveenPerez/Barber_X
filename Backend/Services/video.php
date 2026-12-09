<?php

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/VideoRepository.php';
require_once __DIR__ . '/VideoService.php';

// Método handleVideoService: Gestiona la solicitud HTTP, valida permisos y delega la operación.
function handleVideoService(): void
{
    $service = new VideoService(new VideoRepository());
    $service->handle(
        (string)($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        $_SESSION['usuario'] ?? null,
        (int)($_SERVER['CONTENT_LENGTH'] ?? 0),
        $_POST,
        $_FILES
    );
}
