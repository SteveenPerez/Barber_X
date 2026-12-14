<?php
// Limpia y registra errores. POO: clase utilitaria y metodos estaticos (lineas 11, 14 y 28); no muestra un pilar clasico claro.

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/ConexionBaseDatos.php';

/**
 * Servicio centralizado para sanitizar y registrar errores de calidad.
 */
final class CalidadLogger
{
    // Método sanitizarDetalle: Implementa la operación sanitizarDetalle dentro de esta clase.
    public static function sanitizarDetalle(string $detalle): string
    {
        $detalle = preg_replace(
            '/\b(password|contrasena|token|authorization|cookie)\b\s*[:=]\s*(?:(?:bearer|basic)\s+)?("[^"]*"|\'[^\']*\'|[^\s,;]+)/i',
            '$1=[oculto]',
            $detalle
        ) ?? $detalle;

        return function_exists('mb_substr')
            ? mb_substr($detalle, 0, 10000, 'UTF-8')
            : substr($detalle, 0, 10000);
    }

    // Método registrarError: Registra la operación o el registro en el destino correspondiente.
    public static function registrarError(?ConexionBaseDatos $conexion, string $titulo, string $mensaje): void
    {
        if ($conexion instanceof ConexionBaseDatos) {
            try {
                $tituloCorto = function_exists('mb_substr')
                    ? mb_substr($titulo, 0, 120, 'UTF-8')
                    : substr($titulo, 0, 120);
                $conexion->recordQualityError($tituloCorto, self::sanitizarDetalle($mensaje));
            } catch (PDOException $error) {
                error_log('No se pudo guardar el error de BARBER X en el registro de calidad: ' . $error->getMessage());
            }
        }

        error_log($mensaje);
    }
}
