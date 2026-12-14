<?php
// Prueba la validacion y acciones del catalogo. POO: abstraccion/polimorfismo al implementar la interfaz (linea 11) y encapsulamiento con $nextId privado (linea 34).

declare(strict_types=1);

require_once __DIR__ . '/../Backend/Controllers/ApiResponse.php';
require_once __DIR__ . '/../Backend/Repositories/ServicioRepositoryInterface.php';
require_once __DIR__ . '/../Backend/Services/ServicioService.php';

// Bloque de clase InMemoryServicioRepository: define el componente y su responsabilidad dentro de la aplicación.
final class InMemoryServicioRepository implements ServicioRepositoryInterface
{
    /** @var array<int, array<string, mixed>> */
    public array $servicios = [
        [
            'id' => 1,
            'nombre' => 'Corte clásico a tijera o máquina',
            'descripcion' => 'Corte tradicional',
            'precio' => '25.00',
            'duracion' => 30,
            'activo' => 1,
        ],
        [
            'id' => 2,
            'nombre' => 'Servicio inactivo',
            'descripcion' => 'Oculto',
            'precio' => '15.00',
            'duracion' => 20,
            'activo' => 0,
        ],
    ];

    public bool $barberoAutorizado = true;
    private int $nextId = 3;

    // Método esBarberoAutorizado: Comprueba que el barbero esté autorizado y activo.
    public function esBarberoAutorizado(int $idBarbero): bool
    {
        return $this->barberoAutorizado;
    }

    // Método listar: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listar(bool $soloActivos): array
    {
        if (!$soloActivos) {
            return $this->servicios;
        }
        return array_values(array_filter(
            $this->servicios,
            static fn(array $s): bool => (int)$s['activo'] === 1
        ));
    }

    // Método existeNombre: Comprueba si existe un registro que cumpla la condición.
    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        foreach ($this->servicios as $servicio) {
            if ($servicio['nombre'] === $nombre && ($excluirId === null || (int)$servicio['id'] !== $excluirId)) {
                return true;
            }
        }
        return false;
    }

    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(array $datos): int
    {
        $id = $this->nextId++;
        $datos['id'] = $id;
        $this->servicios[] = $datos;
        return $id;
    }

    // Método actualizar: Actualiza un registro existente con los datos proporcionados.
    public function actualizar(int $id, array $datos): bool
    {
        foreach ($this->servicios as $index => $servicio) {
            if ((int)$servicio['id'] === $id) {
                $datos['id'] = $id;
                $this->servicios[$index] = $datos;
                return true;
            }
        }
        return false;
    }

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool
    {
        foreach ($this->servicios as $servicio) {
            if ((int)$servicio['id'] === $id) {
                return true;
            }
        }
        return false;
    }
}

$passed = 0;
$failed = 0;

// Método assertTrue: Implementa la operación assertTrue dentro de esta clase.
function assertTrue(bool $condition, string $message): void
{
    global $passed, $failed;
    if ($condition) {
        $passed++;
    } else {
        $failed++;
        fwrite(STDERR, "FAIL: {$message}\n");
    }
}

// Método assertApiException: Implementa la operación assertApiException dentro de esta clase.
function assertApiException(callable $fn, int $expectedStatus, string $message): ?ApiResponseException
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

// 1. Validación de datos
$repo = new InMemoryServicioRepository();
$service = new ServicioService($repo);

$validado = $service->validar([
    'nombre' => '  Corte Moderno  ',
    'descripcion' => '  Con estilo  ',
    'precio' => '050.5',
    'duracion' => 45,
    'activo' => '1',
]);
assertTrue($validado['nombre'] === 'Corte Moderno', 'Normaliza espacios en nombre');
assertTrue($validado['precio'] === '50.50', 'Normaliza precio 050.5 -> 50.50');
assertTrue($validado['activo'] === 1, 'Convierte activo a int');

assertApiException(
    static fn() => $service->validar(['nombre' => '', 'precio' => '10', 'duracion' => 30]),
    422,
    'Rechaza nombre vacío'
);
assertApiException(
    static fn() => $service->validar(['nombre' => str_repeat('a', 101), 'precio' => '10', 'duracion' => 30]),
    422,
    'Rechaza nombre > 100 caracteres'
);
assertApiException(
    static fn() => $service->validar(['nombre' => 'Corte', 'descripcion' => str_repeat('a', 2001), 'precio' => '10', 'duracion' => 30]),
    422,
    'Rechaza descripción > 2000 caracteres'
);
assertApiException(
    static fn() => $service->validar(['nombre' => 'Corte', 'precio' => '-5', 'duracion' => 30]),
    422,
    'Rechaza precio inválido'
);
assertApiException(
    static fn() => $service->validar(['nombre' => 'Corte', 'precio' => '10', 'duracion' => 4]),
    422,
    'Rechaza duración < 5'
);
assertApiException(
    static fn() => $service->validar(['nombre' => 'Corte', 'precio' => '10', 'duracion' => 721]),
    422,
    'Rechaza duración > 720'
);
assertApiException(
    static fn() => $service->validar(['nombre' => 'Corte', 'precio' => '10', 'duracion' => 30, 'activo' => '2']),
    422,
    'Rechaza activo inválido'
);

// 2. Autorización y GET
assertApiException(
    static fn() => $service->handle('GET', null, [], null),
    401,
    'Rechaza usuario sin sesión'
);

$resAdmin = assertApiException(
    static fn() => $service->handle('GET', ['id' => 1, 'rol' => 'admin'], [], null),
    200,
    'Admin obtiene 200 en GET'
);
assertTrue($resAdmin !== null && count($resAdmin->body) === 2, 'Admin ve todos los servicios (activos e inactivos)');

$resCliente = assertApiException(
    static fn() => $service->handle('GET', ['id' => 2, 'rol' => 'cliente'], [], null),
    200,
    'Cliente obtiene 200 en GET'
);
assertTrue($resCliente !== null && count($resCliente->body) === 1, 'Cliente solo ve servicios activos');

// 3. POST y PUT
assertApiException(
    static fn() => $service->handle('POST', ['id' => 2, 'rol' => 'cliente'], [], ['nombre' => 'Nuevo', 'precio' => '20', 'duracion' => 30]),
    403,
    'Cliente no puede crear servicios'
);

assertApiException(
    static fn() => $service->handle('POST', ['id' => 1, 'rol' => 'admin'], [], ['nombre' => 'Corte clásico a tijera o máquina', 'precio' => '20', 'duracion' => 30]),
    409,
    'Rechaza nombre duplicado en POST'
);

$resPost = assertApiException(
    static fn() => $service->handle('POST', ['id' => 1, 'rol' => 'admin'], [], ['nombre' => 'Tinte', 'precio' => '40', 'duracion' => 60]),
    201,
    'Admin crea servicio exitosamente'
);
assertTrue($resPost !== null && ($resPost->body['id'] ?? 0) === 3, 'Asigna nuevo ID al crear');

assertApiException(
    static fn() => $service->handle('PUT', ['id' => 1, 'rol' => 'admin'], ['id' => '0'], ['nombre' => 'Tinte', 'precio' => '40', 'duracion' => 60]),
    400,
    'Rechaza ID inválido en PUT'
);

assertApiException(
    static fn() => $service->handle('PUT', ['id' => 1, 'rol' => 'admin'], ['id' => '999'], ['nombre' => 'Inexistente', 'precio' => '40', 'duracion' => 60]),
    404,
    'Devuelve 404 si el servicio no existe en PUT'
);

$resPut = assertApiException(
    static fn() => $service->handle('PUT', ['id' => 1, 'rol' => 'admin'], ['id' => '3'], ['nombre' => 'Tinte Premium', 'precio' => '55', 'duracion' => 60]),
    200,
    'Admin actualiza servicio exitosamente'
);
assertTrue($resPut !== null && ($resPut->body['nombre'] ?? '') === 'Tinte Premium', 'Devuelve datos actualizados en PUT');

echo "Pruebas completadas: {$passed} pasaron, {$failed} fallaron.\n";
exit($failed > 0 ? 1 : 0);
