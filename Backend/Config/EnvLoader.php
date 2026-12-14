<?php
// Lee la configuracion local del archivo .env. POO: encapsulamiento en la clase (linea 9) y el estado privado (linea 11).

declare(strict_types=1);

/**
 * Cargador ligero de variables de entorno desde archivo .env.
 */
final class EnvLoader
{
    private static bool $loaded = false;

    // Método load: Implementa la operación load dentro de esta clase.
    public static function load(?string $envPath = null): void
    {
        if (self::$loaded) {
            return;
        }
        self::$loaded = true;

        $path = $envPath ?? dirname(__DIR__, 2) . '/.env';
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '#')) {
                continue;
            }
            $pos = strpos($trimmed, '=');
            if ($pos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $pos));
            $value = trim(substr($trimmed, $pos + 1));
            $value = trim($value, "\"'");

            if ($key !== '' && !array_key_exists($key, $_ENV)) {
                $_ENV[$key] = $value;
                putenv("{$key}={$value}");
            }
        }
    }

    // Método get: Implementa la operación get dentro de esta clase.
    public static function get(string $key, string $default = ''): string
    {
        self::load();
        $val = $_ENV[$key] ?? getenv($key);
        return ($val !== false && $val !== null) ? (string)$val : $default;
    }
}
