<?php
// Recibe solicitudes de recuperación de contraseña y las entrega a RecuperacionService.

declare(strict_types=1);

require_once __DIR__ . '/ApiResponse.php';
require_once __DIR__ . '/../Repositories/RecuperacionRepository.php';
require_once __DIR__ . '/../Services/RecuperacionService.php';

function handleRecuperacionService(): void
{
    $metodo = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    $raw = file_get_contents('php://input');
    $body = null;
    if ($raw !== false && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        $body = is_array($decoded) ? $decoded : null;
    }

    $repository = new RecuperacionRepository();
    $service = new RecuperacionService($repository);
    $service->handle($metodo, $body);
}

sendApiResponse('handleRecuperacionService');
