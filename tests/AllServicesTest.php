<?php
// Comprueba los servicios principales. POO: abstraccion y polimorfismo con repositorios de prueba que implementan interfaces (lineas 56, 70, 87 y 106).

declare(strict_types=1);

require_once __DIR__ . '/../Backend/Config/Autoloader.php';
require_once __DIR__ . '/../Backend/Controllers/ApiResponse.php';
require_once __DIR__ . '/../Backend/Services/CalidadLogger.php';
require_once __DIR__ . '/../Backend/Services/BarberoService.php';
require_once __DIR__ . '/../Backend/Services/ManualService.php';
require_once __DIR__ . '/../Backend/Services/CalidadService.php';
require_once __DIR__ . '/../Backend/Services/CitaService.php';
require_once __DIR__ . '/../Backend/Services/PersonaService.php';
require_once __DIR__ . '/../Backend/Services/SesionService.php';

$passed = 0;
$failed = 0;

// Método check: Implementa la operación check dentro de esta clase.
function check(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$message}\n");
    }
}

// Método checkApi: Implementa la operación checkApi dentro de esta clase.
function checkApi(callable $fn, int $expectedStatus, string $message): ?ApiResponseException
{
    global $passed, $failed;
    try {
        $fn();
        $failed++;
        fwrite(STDERR, "FAIL: {$message} (no se lanzó ApiResponseException)\n");
        return null;
    } catch (ApiResponseException $e) {
        if ($e->statusCode === $expectedStatus) {
            $passed++;
        } else {
            $failed++;
            fwrite(STDERR, "FAIL: {$message} (esperado {$expectedStatus}, recibido {$e->statusCode})\n");
        }
        return $e;
    }
}

// 1. CalidadLogger
$sanitizado = CalidadLogger::sanitizarDetalle('Error con password=secreto123 y token: abcdef');
check(str_contains($sanitizado, 'password=[oculto]') && !str_contains($sanitizado, 'secreto123'), 'CalidadLogger oculta credenciales');

// 2. BarberoService
$barberoRepo = new class implements BarberoRepositoryInterface {
    // Método listarActivos: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listarActivos(): array
    {
        return [['id' => 1, 'nombre' => 'Carlos', 'apellido' => 'Pérez', 'especialidad' => 'Fade']];
    }
};
$barberoService = new BarberoService($barberoRepo);
checkApi(static fn() => $barberoService->handle('GET', null), 401, 'BarberoService rechaza sin sesión');
checkApi(static fn() => $barberoService->handle('POST', ['id' => 1, 'rol' => 'cliente']), 405, 'BarberoService rechaza POST');
$resBarberos = checkApi(static fn() => $barberoService->handle('GET', ['id' => 1, 'rol' => 'cliente']), 200, 'BarberoService lista activos');
check($resBarberos !== null && count($resBarberos->body) === 1, 'BarberoService devuelve 1 barbero');

// 3. ManualService
$manualRepo = new class implements ManualRepositoryInterface {
    public ?array $data = null;
    // Método obtener: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtener(): ?array { return $this->data; }
    // Método guardar: Implementa la operación guardar dentro de esta clase.
    public function guardar(string $titulo, string $contenido): void { $this->data = ['titulo' => $titulo, 'contenido' => $contenido, 'actualizado_en' => '2026-12-09']; }
    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(): void { $this->data = null; }
};
$manualService = new ManualService($manualRepo);
checkApi(static fn() => $manualService->handle('GET', null, null), 401, 'ManualService rechaza sin sesión');
checkApi(static fn() => $manualService->handle('PUT', ['id' => 2, 'rol' => 'cliente'], ['titulo' => 'T', 'contenido' => 'C']), 403, 'ManualService solo admin edita');
checkApi(static fn() => $manualService->handle('PUT', ['id' => 1, 'rol' => 'admin'], ['titulo' => 'Guía', 'contenido' => 'Contenido']), 200, 'ManualService admin guarda');
$resManual = checkApi(static fn() => $manualService->handle('GET', ['id' => 2, 'rol' => 'cliente'], null), 200, 'ManualService cliente lee');
check($resManual !== null && ($resManual->body['titulo'] ?? '') === 'Guía', 'ManualService devuelve título guardado');

// 4. CalidadService
$calidadRepo = new class implements CalidadRepositoryInterface {
    public array $items = [];
    // Método listarRegistros: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listarRegistros(): array { return $this->items; }
    // Método obtenerResumen: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerResumen(): array { return ['total' => count($this->items), 'errores_abiertos' => 0, 'sugerencias_pendientes' => count($this->items), 'resueltos' => 0]; }
    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(array $datos): int { $this->items[] = $datos; return count($this->items); }
    // Método actualizarEstado: Actualiza un registro existente con los datos proporcionados.
    public function actualizarEstado(int $id, string $estado): bool { return $id === 1; }
    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool { return $id === 1; }
};
$calidadService = new CalidadService($calidadRepo);
checkApi(static fn() => $calidadService->handle('GET', ['id' => 2, 'rol' => 'cliente'], [], null), 403, 'CalidadService cliente no lista registros');
checkApi(static fn() => $calidadService->handle('POST', ['id' => 2, 'rol' => 'cliente'], [], ['titulo' => 'Idea', 'detalle' => 'Mejorar app', 'tipo' => 'sugerencia']), 201, 'CalidadService cliente crea sugerencia');
checkApi(static fn() => $calidadService->handle('GET', ['id' => 1, 'rol' => 'admin'], [], null), 200, 'CalidadService admin consulta registros');

// 5. PersonaService
$personaRepo = new class implements PersonaRepositoryInterface {
    // Método listar: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listar(string $tipo): array { return [['id' => 1, 'nombre' => 'Ana', 'apellido' => 'Gómez', 'telefono' => '3001234567', 'email' => 'ana@test.com', 'activo' => 1]]; }
    // Método existeEmailEnCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnCategoria(string $tipo, string $email, ?int $excluirId = null): bool { return false; }
    // Método existeEmailEnOtraCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnOtraCategoria(string $tipo, string $email): bool { return false; }
    // Método tieneCuentaBarberoAutorizada: Implementa la operación tieneCuentaBarberoAutorizada dentro de esta clase.
    public function tieneCuentaBarberoAutorizada(int $idBarbero): bool { return true; }
    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(string $tipo, array $persona, string $passwordHash = ''): int { return 10; }
    // Método actualizar: Actualiza un registro existente con los datos proporcionados.
    public function actualizar(string $tipo, int $id, array $persona, string $passwordHash = ''): bool { return $id === 10; }
    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(string $tipo, int $id): bool { return $id === 10; }
    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(string $tipo, int $id): bool { return $id === 10; }
    // Método beginTransaction: Inicia una transacción para agrupar operaciones relacionadas.
    public function beginTransaction(): void {}
    // Método commit: Implementa la operación commit dentro de esta clase.
    public function commit(): void {}
    // Método rollBack: Revierte una transacción activa.
    public function rollBack(): void {}
    // Método inTransaction: Indica si la conexión tiene una transacción activa.
    public function inTransaction(): bool { return false; }
};
$personaService = new PersonaService($personaRepo);
checkApi(static fn() => $personaService->handle('GET', ['id' => 2, 'rol' => 'cliente'], ['tipo' => 'clientes'], null), 403, 'PersonaService rechaza no-admin');
checkApi(static fn() => $personaService->handle('GET', ['id' => 1, 'rol' => 'admin'], ['tipo' => 'invalido'], null), 400, 'PersonaService rechaza tipo inválido');
checkApi(static fn() => $personaService->handle('GET', ['id' => 1, 'rol' => 'admin'], ['tipo' => 'clientes'], null), 200, 'PersonaService admin lista clientes');

// 6. LoginRateLimiter
$_SESSION = [];
for ($i = 0; $i < 5; $i++) {
    LoginRateLimiter::registrarFallo('test@barberx.com');
}
check(LoginRateLimiter::estaBloqueado('test@barberx.com') === true, 'LoginRateLimiter bloquea tras 5 fallos');
LoginRateLimiter::limpiar('test@barberx.com');
check(LoginRateLimiter::estaBloqueado('test@barberx.com') === false, 'LoginRateLimiter limpia bloqueo');

// 7. ReporteService
$reporteService = new ReporteService();
checkApi(static fn() => $reporteService->validarAccesoAdmin(['id' => 2, 'rol' => 'cliente']), 403, 'ReporteService rechaza no-admin');

echo "Pruebas globales completadas: {$passed} pasaron, {$failed} fallaron.\n";
exit($failed > 0 ? 1 : 0);
