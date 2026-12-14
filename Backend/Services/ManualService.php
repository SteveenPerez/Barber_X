<?php
// Gestiona la consulta y edicion del manual. POO: encapsulamiento del repositorio privado (linea 14) y abstraccion por interfaz (constructor linea 17).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/ManualRepositoryInterface.php';

/**
 * Servicio de negocio para consultar, editar y eliminar el manual de usuario.
 */
final class ManualService
{
    private ManualRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(ManualRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed>|null $usuarioSesion
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $usuarioSesion, ?array $body): void
    {
        if (!is_array($usuarioSesion)) {
            $this->responder(401, ['error' => 'Inicia sesión para consultar el manual.']);
        }

        try {
            if ($metodo === 'GET') {
                $manual = $this->repository->obtener();
                $this->responder(200, $manual ?? ['titulo' => 'Manual de usuario', 'contenido' => '', 'actualizado_en' => null]);
            }

            if ($metodo === 'PUT') {
                if (($usuarioSesion['rol'] ?? '') !== 'admin') {
                    $this->responder(403, ['error' => 'Solo el administrador puede editar el manual.']);
                }
                if (!is_array($body)) {
                    $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
                }

                $titulo = trim((string)($body['titulo'] ?? ''));
                $contenido = trim((string)($body['contenido'] ?? ''));
                $longitudTitulo = function_exists('mb_strlen') ? mb_strlen($titulo, 'UTF-8') : strlen($titulo);
                $longitudContenido = function_exists('mb_strlen') ? mb_strlen($contenido, 'UTF-8') : strlen($contenido);

                if ($titulo === '' || $longitudTitulo > 120 || $contenido === '' || $longitudContenido > 100000) {
                    $this->responder(422, ['error' => 'Escribe un título y contenido; el título admite 120 caracteres y el manual 100.000.']);
                }

                $this->repository->guardar($titulo, $contenido);
                $this->responder(200, ['mensaje' => 'El manual fue actualizado.']);
            }

            if ($metodo === 'DELETE') {
                if (($usuarioSesion['rol'] ?? '') !== 'admin') {
                    $this->responder(403, ['error' => 'Solo el administrador puede eliminar el manual.']);
                }
                $this->repository->eliminar();
                $this->responder(200, ['mensaje' => 'El manual fue eliminado.']);
            }

            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, PUT, DELETE']);
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Gestión del manual', 'Error en el manual de BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible gestionar el manual. Verifica la base de datos.']);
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
