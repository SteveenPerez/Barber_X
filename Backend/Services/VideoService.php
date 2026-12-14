<?php
// Gestiona el video tutorial y su archivo. POO: encapsulamiento en propiedades privadas (lineas 17-18) y abstraccion por interfaz (constructor linea 21).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/VideoRepositoryInterface.php';

/**
 * Servicio de negocio para consultar y administrar el video tutorial.
 */
final class VideoService
{
    private const LIMITE_BYTES = 220 * 1024 * 1024;
    private const PATRON_ARCHIVO = '/\Atutorial-[a-f0-9]{24}\.mp4\z|\Atutorial\.mp4\z/';

    private VideoRepositoryInterface $repository;
    private string $directorioVideos;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(VideoRepositoryInterface $repository, ?string $directorioVideos = null)
    {
        $this->repository = $repository;
        $this->directorioVideos = $directorioVideos ?? dirname(__DIR__, 2) . '/videos';
    }

    /**
     * @param array<string, mixed>|null $usuarioSesion
     * @param array<string, mixed> $postData
     * @param array<string, mixed> $filesData
     */
    public function handle(
        string $metodo,
        ?array $usuarioSesion,
        int $contentLength = 0,
        array $postData = [],
        array $filesData = []
    ): void {
        if (!is_array($usuarioSesion)) {
            $this->responder(401, ['error' => 'Inicia sesión para consultar el video explicativo.']);
        }

        $esAdmin = ($usuarioSesion['rol'] ?? '') === 'admin';
        if ($metodo !== 'GET' && !$esAdmin) {
            $this->responder(403, ['error' => 'Solo el administrador puede editar o eliminar el video.']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            if ($metodo === 'GET') {
                $video = $this->repository->obtener();
                $archivo = $video['archivo'] ?? null;
                $disponible = $this->esArchivoValido($archivo)
                    && is_file($this->directorioVideos . '/' . $archivo);

                $this->responder(200, [
                    'titulo' => $video['titulo'] ?? '',
                    'descripcion' => $video['descripcion'] ?? '',
                    'video_url' => $disponible ? 'videos/' . rawurlencode((string)$archivo) : null,
                ]);
            }

            if ($metodo === 'POST') {
                $this->manejarPost($contentLength, $postData, $filesData);
            }

            if ($metodo === 'DELETE') {
                $this->manejarDelete();
            }

            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST, DELETE']);
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Gestión de video', 'Error en el video de BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible gestionar el video. Verifica la base de datos.']);
        }
    }

    /**
     * @param array<string, mixed> $postData
     * @param array<string, mixed> $filesData
     */
    private function manejarPost(int $contentLength, array $postData, array $filesData): void
    {
        if ($contentLength > self::LIMITE_BYTES + 1024 * 1024) {
            $this->responder(413, ['error' => 'El video supera el límite de 220 MB.']);
        }

        $titulo = trim((string)($postData['titulo'] ?? ''));
        $descripcion = trim((string)($postData['descripcion'] ?? ''));
        $longitudTitulo = function_exists('mb_strlen') ? mb_strlen($titulo, 'UTF-8') : strlen($titulo);
        $longitudDescripcion = function_exists('mb_strlen') ? mb_strlen($descripcion, 'UTF-8') : strlen($descripcion);

        if ($titulo === '' || $longitudTitulo > 120 || $longitudDescripcion > 2000) {
            $this->responder(422, ['error' => 'Escribe un título de hasta 120 caracteres y una descripción de hasta 2.000 caracteres.']);
        }

        $archivoAnterior = $this->repository->obtenerArchivoActual();
        $archivoNuevo = null;
        $carga = $filesData['video'] ?? null;

        if ($carga !== null && ($carga['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $archivoNuevo = $this->procesarArchivoCargado($carga);
        } elseif ($archivoAnterior === null) {
            $this->responder(422, ['error' => 'Selecciona un archivo MP4 para agregar el video.']);
        }

        try {
            $this->repository->guardar($titulo, $descripcion, $archivoNuevo);
        } catch (PDOException $error) {
            if ($archivoNuevo !== null && is_file($this->directorioVideos . '/' . $archivoNuevo)) {
                unlink($this->directorioVideos . '/' . $archivoNuevo);
            }
            throw $error;
        }

        if ($archivoNuevo !== null && $this->esArchivoValido($archivoAnterior)) {
            $rutaAnterior = $this->directorioVideos . '/' . $archivoAnterior;
            if (is_file($rutaAnterior) && !unlink($rutaAnterior)) {
                $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
                CalidadLogger::registrarError($conexion, 'Eliminación de video anterior', 'No se pudo eliminar el video anterior de BARBER x: ' . $archivoAnterior);
                $this->responder(500, ['error' => 'El video se actualizó, pero no se pudo eliminar el archivo anterior del servidor.']);
            }
        }

        $this->responder(200, ['mensaje' => 'El video explicativo fue actualizado.']);
    }

    // Método manejarDelete: Gestiona una parte específica de la operación y devuelve su respuesta.
    private function manejarDelete(): void
    {
        $archivoAnterior = $this->repository->obtenerArchivoActual();
        $this->repository->eliminar();

        if ($this->esArchivoValido($archivoAnterior)) {
            $rutaAnterior = $this->directorioVideos . '/' . $archivoAnterior;
            if (is_file($rutaAnterior) && !unlink($rutaAnterior)) {
                $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
                CalidadLogger::registrarError($conexion, 'Eliminación de video', 'No se pudo eliminar el video de BARBER x: ' . $archivoAnterior);
                $this->responder(500, ['error' => 'El registro se eliminó, pero el archivo de video no pudo borrarse del servidor.']);
            }
        }

        $this->responder(200, ['mensaje' => 'El video explicativo fue eliminado.']);
    }

    /**
     * @param array<string, mixed> $carga
     */
    private function procesarArchivoCargado(array $carga): string
    {
        if (($carga['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $mensaje = match ($carga['error']) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'El video supera el límite de 220 MB.',
                UPLOAD_ERR_PARTIAL => 'El video no se cargó completo. Inténtalo otra vez.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'El servidor no pudo guardar el archivo temporal.',
                default => 'No se pudo recibir el video. Inténtalo otra vez.',
            };
            $this->responder(422, ['error' => $mensaje]);
        }

        if ((int)($carga['size'] ?? 0) > self::LIMITE_BYTES) {
            $this->responder(413, ['error' => 'El video supera el límite de 220 MB.']);
        }

        $extension = strtolower(pathinfo((string)($carga['name'] ?? ''), PATHINFO_EXTENSION));
        $archivoTemporal = (string)($carga['tmp_name'] ?? '');
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $tipoMime = $finfo->file($archivoTemporal);

        if ($extension !== 'mp4' || $tipoMime !== 'video/mp4') {
            $this->responder(422, ['error' => 'Selecciona un archivo MP4 válido.']);
        }

        if (!is_dir($this->directorioVideos) && !mkdir($this->directorioVideos, 0755, true) && !is_dir($this->directorioVideos)) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Almacenamiento de video', 'No se pudo crear el directorio de videos de BARBER x.');
            $this->responder(500, ['error' => 'No fue posible preparar el almacenamiento del video.']);
        }

        $archivoNuevo = 'tutorial-' . bin2hex(random_bytes(12)) . '.mp4';
        if (!move_uploaded_file($archivoTemporal, $this->directorioVideos . '/' . $archivoNuevo)) {
            $this->responder(500, ['error' => 'No fue posible guardar el video cargado.']);
        }

        return $archivoNuevo;
    }

    // Método esArchivoValido: Implementa la operación esArchivoValido dentro de esta clase.
    private function esArchivoValido(?string $archivo): bool
    {
        return $archivo !== null && preg_match(self::PATRON_ARCHIVO, $archivo) === 1;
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
