<?php
// Guarda y consulta los datos del video. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/VideoRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de video tutorial.
 */
final class VideoRepository implements VideoRepositoryInterface
{
    private ConexionBaseDatos $conexion;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(?ConexionBaseDatos $conexion = null)
    {
        $this->conexion = $conexion ?? new ConexionBaseDatos();
    }

    // Método getConexion: Devuelve la instancia de conexión disponible para las consultas.
    public function getConexion(): ConexionBaseDatos
    {
        return $this->conexion;
    }

    // Método obtener: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtener(): ?array
    {
        $video = $this->conexion->query(
            "SELECT titulo, descripcion, archivo FROM video_tutorial WHERE id_video = 1"
        )->fetch();
        return is_array($video) ? $video : null;
    }

    // Método obtenerArchivoActual: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerArchivoActual(): ?string
    {
        $row = $this->conexion->query("SELECT archivo FROM video_tutorial WHERE id_video = 1")->fetch();
        return is_array($row) ? ($row['archivo'] ?? null) : null;
    }

    // Método guardar: Implementa la operación guardar dentro de esta clase.
    public function guardar(string $titulo, string $descripcion, ?string $archivo): void
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO video_tutorial (id_video, titulo, descripcion, archivo)
             VALUES (1, :titulo, :descripcion, :archivo)
             ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), descripcion = VALUES(descripcion),
                 archivo = COALESCE(VALUES(archivo), archivo)"
        );
        $stmt->execute([
            'titulo' => $titulo,
            'descripcion' => $descripcion,
            'archivo' => $archivo,
        ]);
    }

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(): void
    {
        $this->conexion->exec("DELETE FROM video_tutorial WHERE id_video = 1");
    }
}
