<?php
// Comprueba permisos para reportes. POO: clase y metodo publico (lineas 12 y 17); no se aprecia un pilar clasico especifico.

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/ConexionBaseDatos.php';

/**
 * Servicio OOP para autorización y enrutamiento de reportes.
 */
final class ReporteService
{
    /**
     * @param array<string, mixed>|null $usuarioSesion
     */
    public function validarAccesoAdmin(?array $usuarioSesion): void
    {
        if (!is_array($usuarioSesion) || ($usuarioSesion['rol'] ?? '') !== 'admin') {
            throw new ApiResponseException(403, ['error' => 'Solo el administrador puede consultar o generar reportes.']);
        }
    }
}
