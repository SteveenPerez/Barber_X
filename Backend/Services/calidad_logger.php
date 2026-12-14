<?php
// Expone utilidades para registrar errores. POO: no implementa pilares; delega en CalidadLogger (lineas 11 y 17).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';

// Método sanitizarDetalleCalidad: Implementa la operación sanitizarDetalleCalidad dentro de esta clase.
function sanitizarDetalleCalidad(string $detalle): string
{
    return CalidadLogger::sanitizarDetalle($detalle);
}

// Método registrarErrorAplicacion: Registra la operación o el registro en el destino correspondiente.
function registrarErrorAplicacion(?ConexionBaseDatos $conexion, string $titulo, string $mensaje): void
{
    CalidadLogger::registrarError($conexion, $titulo, $mensaje);
}
