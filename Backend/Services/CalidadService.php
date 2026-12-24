<?php
// Gestiona reportes de calidad. POO: encapsulamiento del repositorio privado (linea 17) y abstraccion por interfaz (constructor linea 20).

declare(strict_types=1);

require_once __DIR__ . '/../Repositories/CalidadRepositoryInterface.php';

/**
 * Servicio de negocio para gestionar registros de calidad y sugerencias.
 */
final class CalidadService
{
    private const ROLES_PERMITIDOS = ['admin', 'cliente'];
    private const ESTADOS_VALIDOS = ['nuevo', 'en_revision', 'en_proceso', 'resuelto', 'descartado'];
    private const SEVERIDADES_VALIDAS = ['baja', 'media', 'alta', 'critica'];

    private CalidadRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(CalidadRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed>|null $usuario
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $usuario, array $queryParams, ?array $body): void
    {
        if (!is_array($usuario) || !in_array($usuario['rol'] ?? '', self::ROLES_PERMITIDOS, true)) {
            $this->responder(401, ['error' => 'Inicia sesión con una cuenta autorizada para enviar sugerencias o consultar calidad.']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            if ($metodo === 'GET') {
                if ($usuario['rol'] !== 'admin') {
                    $this->responder(403, ['error' => 'Solo el administrador puede consultar los registros de calidad.']);
                }
                $this->responder(200, [
                    'registros' => $this->repository->listarRegistros(),
                    'resumen' => $this->repository->obtenerResumen(),
                ]);
            }

            if ($metodo === 'POST') {
                $this->manejarPost($usuario, $body);
            }

            if ($metodo === 'PUT') {
                $this->manejarPut($usuario, $queryParams, $body);
            }

            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST, PUT']);
        } catch (PDOException $error) {
            error_log('Error en el módulo de calidad de BARBER X: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible guardar o consultar el registro. Verifica que la base de datos tenga la tabla de calidad y los permisos necesarios.']);
        }
    }

    /**
     * @param array<string, mixed> $usuario
     * @param array<string, mixed>|null $body
     */
    private function manejarPost(array $usuario, ?array $body): void
    {
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }

        $titulo = trim((string)($body['titulo'] ?? ''));
        $detalle = trim((string)($body['detalle'] ?? ''));
        $longitudTitulo = function_exists('mb_strlen') ? mb_strlen($titulo, 'UTF-8') : strlen($titulo);
        $longitudDetalle = function_exists('mb_strlen') ? mb_strlen($detalle, 'UTF-8') : strlen($detalle);

        if ($titulo === '' || $longitudTitulo > 120 || $detalle === '' || $longitudDetalle > 2000) {
            $this->responder(422, ['error' => 'Escribe un título y un detalle; el título admite 120 caracteres y el detalle 2.000.']);
        }

        if ($usuario['rol'] === 'cliente') {
            $tipo = (string)($body['tipo'] ?? 'sugerencia');
            if (!in_array($tipo, ['error', 'sugerencia'], true)) {
                $this->responder(422, ['error' => 'Selecciona si deseas reportar un error o enviar una sugerencia.']);
            }
            $origen = 'cliente';
            $severidad = 'media';
            $idCliente = (int)$usuario['id'];
        } else {
            $tipo = (string)($body['tipo'] ?? '');
            $severidad = (string)($body['severidad'] ?? 'media');
            if (!in_array($tipo, ['error', 'sugerencia'], true)
                || !in_array($severidad, self::SEVERIDADES_VALIDAS, true)) {
                $this->responder(422, ['error' => 'Selecciona un tipo y una severidad válidos.']);
            }
            $origen = 'administrador';
            $idCliente = null;
        }

        $id = $this->repository->crear([
            'tipo' => $tipo,
            'origen' => $origen,
            'titulo' => $titulo,
            'detalle' => $detalle,
            'severidad' => $severidad,
            'id_cliente' => $idCliente,
        ]);

        $this->responder(201, [
            'id' => $id,
            'mensaje' => $tipo === 'sugerencia' ? 'Tu sugerencia fue enviada para revisión.' : 'El registro de calidad fue creado.',
        ]);
    }

    /**
     * @param array<string, mixed> $usuario
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed>|null $body
     */
    private function manejarPut(array $usuario, array $queryParams, ?array $body): void
    {
        if ($usuario['rol'] !== 'admin') {
            $this->responder(403, ['error' => 'Solo el administrador puede actualizar el estado de los registros.']);
        }
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }

        $id = filter_var($queryParams['id'] ?? null, FILTER_VALIDATE_INT);
        $estado = (string)($body['estado'] ?? '');

        if (!$id || $id < 1 || !in_array($estado, self::ESTADOS_VALIDOS, true)) {
            $this->responder(422, ['error' => 'El registro o el estado seleccionado no son válidos.']);
        }

        $idEntero = (int)$id;
        if (!$this->repository->actualizarEstado($idEntero, $estado) && !$this->repository->existePorId($idEntero)) {
            $this->responder(404, ['error' => 'No se encontró el registro de calidad solicitado.']);
        }

        $this->responder(200, ['mensaje' => 'El estado del registro fue actualizado.']);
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
