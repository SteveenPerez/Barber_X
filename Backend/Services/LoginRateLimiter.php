<?php
// Limita intentos de inicio de sesion. POO: encapsulamiento del metodo auxiliar privado rutaArchivo (linea 15).

declare(strict_types=1);

/**
 * Limitador de intentos de autenticación persistente en archivo del servidor.
 */
final class LoginRateLimiter
{
    private const MAX_INTENTOS = 5;
    private const MAX_INTENTOS_IP = 15;
    private const VENTANA_SEGUNDOS = 900; // 15 minutos

    // Método rutaArchivoCuenta: Genera la ruta del archivo de intentos por cuenta.
    private static function rutaArchivoCuenta(string $clave): string
    {
        $hash = hash('sha256', 'account|' . strtolower(trim($clave)));
        return sys_get_temp_dir() . '/barberx_rl_acc_' . $hash . '.json';
    }

    // Método rutaArchivoIp: Genera la ruta del archivo de intentos por dirección IP.
    private static function rutaArchivoIp(): string
    {
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
        $hash = hash('sha256', 'ip|' . $ip);
        return sys_get_temp_dir() . '/barberx_rl_ip_' . $hash . '.json';
    }

    // Método estaBloqueadoArchivo: Verifica si un archivo de límite alcanzó el máximo en la ventana.
    private static function estaBloqueadoArchivo(string $archivo, int $maxIntentos): bool
    {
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

        return (int)($registro['conteo'] ?? 0) >= $maxIntentos;
    }

    // Método registrarFalloArchivo: Incrementa el conteo de intentos fallidos en el archivo dado.
    private static function registrarFalloArchivo(string $archivo): void
    {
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

    // Método estaBloqueado: Verifica si la cuenta o la IP están bloqueadas temporalmente.
    public static function estaBloqueado(string $clave): bool
    {
        return self::estaBloqueadoArchivo(self::rutaArchivoCuenta($clave), self::MAX_INTENTOS)
            || self::estaBloqueadoArchivo(self::rutaArchivoIp(), self::MAX_INTENTOS_IP);
    }

    // Método registrarFallo: Registra un intento fallido tanto para la cuenta como para la IP.
    public static function registrarFallo(string $clave): void
    {
        self::registrarFalloArchivo(self::rutaArchivoCuenta($clave));
        self::registrarFalloArchivo(self::rutaArchivoIp());
    }

    // Método limpiar: Limpia los intentos fallidos de la cuenta tras iniciar sesión correctamente.
    public static function limpiar(string $clave): void
    {
        $archivo = self::rutaArchivoCuenta($clave);
        if (is_file($archivo)) {
            @unlink($archivo);
        }
    }
}
