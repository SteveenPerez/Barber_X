<?php
// Lee y guarda el contenido del manual. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/ManualRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio del manual de usuario.
 */
final class ManualRepository implements ManualRepositoryInterface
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
        $manual = $this->conexion->query("SELECT titulo, contenido, actualizado_en FROM manual_usuario WHERE id_manual = 1")->fetch();
        return is_array($manual) ? $manual : null;
    }

    // Método guardar: Implementa la operación guardar dentro de esta clase.
    public function guardar(string $titulo, string $contenido): void
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO manual_usuario (id_manual, titulo, contenido) VALUES (1, :titulo, :contenido)
             ON DUPLICATE KEY UPDATE titulo = VALUES(titulo), contenido = VALUES(contenido)"
        );
        $stmt->execute(['titulo' => $titulo, 'contenido' => $contenido]);
    }

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(): void
    {
        $this->conexion->exec("DELETE FROM manual_usuario WHERE id_manual = 1");
    }
}
