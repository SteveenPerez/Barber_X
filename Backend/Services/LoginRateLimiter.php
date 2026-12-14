<?php
// Limita intentos de inicio de sesion. POO: encapsulamiento del metodo auxiliar privado rutaArchivo (linea 15).

declare(strict_types=1);

/**
 * Limitador de intentos de autenticación persistente en archivo del servidor.
 */
final class LoginRateLimiter
{
    private const MAX_INTENTOS = 5;
    private const VENTANA_SEGUNDOS = 300; // 5 minutos

    // Método rutaArchivo: Implementa la operación rutaArchivo dentro de esta clase.
    private static function rutaArchivo(string $clave): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $hash = hash('sha256', $ip . '|' . strtolower(trim($clave)));
        return sys_get_temp_dir() . '/barberx_rl_' . $hash . '.json';
    }

    // Método estaBloqueado: Implementa la operación estaBloqueado dentro de esta clase.
    public static function estaBloqueado(string $clave): bool
    {
        $archivo = self::rutaArchivo($clave);
        if (!is_file($archivo)) {
            return false;
        }

        $contenido = file_get_contents($archivo);
        $registro = is_string($contenido) ? json_decode($contenido, true) : null;
        if (!is_array($registro)) {
            return false;
        }

        if ((time() - (int)($registro['inicio'] ?? 0)) > self::VENTANA_SEGUNDOS) {
            @unlink($archivo);
            return false;
        }

        return (int)($registro['conteo'] ?? 0) >= self::MAX_INTENTOS;
    }

    // Método registrarFallo: Registra la operación o el registro en el destino correspondiente.
    public static function registrarFallo(string $clave): void
    {
        $archivo = self::rutaArchivo($clave);
        $ahora = time();
        $registro = null;

        if (is_file($archivo)) {
            $contenido = file_get_contents($archivo);
            $registro = is_string($contenido) ? json_decode($contenido, true) : null;
        }

        if (!is_array($registro) || ($ahora - (int)($registro['inicio'] ?? 0)) > self::VENTANA_SEGUNDOS) {
            $nuevo = ['conteo' => 1, 'inicio' => $ahora];
        } else {
            $nuevo = ['conteo' => (int)($registro['conteo'] ?? 0) + 1, 'inicio' => (int)$registro['inicio']];
        }

        file_put_contents($archivo, json_encode($nuevo), LOCK_EX);
    }

    // Método limpiar: Implementa la operación limpiar dentro de esta clase.
    public static function limpiar(string $clave): void
    {
        $archivo = self::rutaArchivo($clave);
        if (is_file($archivo)) {
            @unlink($archivo);
        }
    }
}
