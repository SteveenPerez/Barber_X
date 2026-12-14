<?php
// Gestiona el catalogo de servicios. POO: encapsulamiento del repositorio privado (linea 16) y abstraccion por interfaz (constructor linea 19).

declare(strict_types=1);

require_once __DIR__ . '/calidad_logger.php';
require_once __DIR__ . '/../Repositories/ServicioRepositoryInterface.php';

/**
 * Servicio de negocio para gestionar el catálogo de servicios de BARBER X.
 */
final class ServicioService
{
    private const ROLES_PERMITIDOS = ['admin', 'cliente', 'barbero'];

    private ServicioRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(ServicioRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * Valida y normaliza los campos de un servicio antes de persistirlo.
     *
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public function validar(array $datos): array
    {
        $nombre = trim((string)($datos['nombre'] ?? ''));
        $descripcion = trim((string)($datos['descripcion'] ?? ''));
        $precio = trim((string)($datos['precio'] ?? ''));
        $duracion = filter_var($datos['duracion'] ?? null, FILTER_VALIDATE_INT);
        $activo = (string)($datos['activo'] ?? '1');

        $longitudNombre = function_exists('mb_strlen') ? mb_strlen($nombre, 'UTF-8') : strlen($nombre);
        $longitudDescripcion = function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion);

        if ($nombre === '' || $longitudNombre > 100) {
            $this->responder(422, ['error' => 'El nombre del servicio es obligatorio y no puede superar 100 caracteres.']);
        }
        if ($longitudDescripcion > 2000) {
            $this->responder(422, ['error' => 'La descripción no puede superar 2000 caracteres.']);
        }
        if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $precio)) {
            $this->responder(422, ['error' => 'Ingresa un precio válido, máximo 99.999.999,99.']);
        }
        if (!$duracion || $duracion < 5 || $duracion > 720) {
            $this->responder(422, ['error' => 'La duración debe estar entre 5 y 720 minutos.']);
        }
        if (!in_array($activo, ['0', '1'], true)) {
            $this->responder(422, ['error' => 'El estado del servicio no es válido.']);
        }

        $partesPrecio = explode('.', $precio, 2);
        $precioEntero = ltrim($partesPrecio[0], '0');

        return [
            'nombre' => $nombre,
            'descripcion' => $descripcion,
            'precio' => ($precioEntero === '' ? '0' : $precioEntero) . '.' . str_pad($partesPrecio[1] ?? '', 2, '0'),
            'duracion' => $duracion,
            'activo' => (int)$activo,
        ];
    }

    /**
     * Procesa la solicitud HTTP de servicios y lanza ApiResponseException con el resultado.
     *
     * @param array<string, mixed>|null $usuarioSesion
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $usuarioSesion, array $queryParams, ?array $body): void
    {
        if (!is_array($usuarioSesion) || !in_array($usuarioSesion['rol'] ?? '', self::ROLES_PERMITIDOS, true)) {
            $this->responder(401, ['error' => 'Inicia sesión para consultar los servicios.']);
        }

        try {
            $esAdmin = $usuarioSesion['rol'] === 'admin';

            if ($usuarioSesion['rol'] === 'barbero' && !$this->repository->esBarberoAutorizado((int)$usuarioSesion['id'])) {
                $this->responder(401, ['error' => 'La cuenta de barbero no está autorizada. Contacta al administrador.']);
            }

            if ($metodo === 'GET') {
                $this->responder(200, $this->repository->listar(!$esAdmin));
            }

            if (!$esAdmin) {
                $this->responder(403, ['error' => 'Solo el administrador puede gestionar los servicios.']);
            }

            if (!in_array($metodo, ['POST', 'PUT'], true)) {
                $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST, PUT']);
            }

            $id = filter_var($queryParams['id'] ?? null, FILTER_VALIDATE_INT);
            if ($metodo === 'PUT' && (!$id || $id < 1)) {
                $this->responder(400, ['error' => 'El identificador del servicio no es válido.']);
            }

            if (!is_array($body)) {
                $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
            }

            $servicio = $this->validar($body);
            $excluirId = ($id && $id > 0) ? (int)$id : null;

            if ($this->repository->existeNombre($servicio['nombre'], $excluirId)) {
                $this->responder(409, ['error' => 'Ya existe un servicio con ese nombre.']);
            }

            if ($metodo === 'POST') {
                $servicio['id'] = $this->repository->crear($servicio);
                $this->responder(201, $servicio);
            }

            $idEntero = (int)$id;
            $servicio['id'] = $idEntero;
            $actualizado = $this->repository->actualizar($idEntero, $servicio);
            if (!$actualizado && !$this->repository->existePorId($idEntero)) {
                $this->responder(404, ['error' => 'No se encontró el servicio solicitado.']);
            }

            $this->responder(200, $servicio);
        } catch (PDOException $error) {
            if ($error->getCode() === '23000') {
                $this->responder(409, ['error' => 'Ya existe un servicio con ese nombre.']);
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            registrarErrorAplicacion($conexion, 'Gestión de servicios', 'Error al consultar servicios de BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible guardar o cargar los servicios. Verifica la base de datos.']);
        }
    }

    /**
     * @param array<string, mixed> $datos
     * @param array<string, string> $headers
     */
    private function responder(int $estado, array $datos, array $headers = []): void
    {
        throw new ApiResponseException($estado, $datos, $headers);
    }
}
