<?php
// Carga clases del backend cuando se necesitan. POO: no aplica un pilar; el registro esta en la linea 9.

declare(strict_types=1);

/**
 * Autoloader PSR-4 ligero para las clases de Backend/ sin requerir Composer.
 */
spl_autoload_register(static function (string $class): void {
    $directorios = [
        __DIR__ . '/../Controllers/',
        __DIR__ . '/../Repositories/',
        __DIR__ . '/../Services/',
        __DIR__ . '/',
    ];

    foreach ($directorios as $dir) {
        $archivo = $dir . $class . '.php';
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});
