<?php
// Consulta barberos disponibles en la base de datos. POO: abstraccion y polimorfismo en la interfaz (linea 12); 
//encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/BarberoRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de barberos.
 */
final class BarberoRepository implements BarberoRepositoryInterface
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

    // Método listarActivos: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listarActivos(): array
    {
        return $this->conexion->query(
            "SELECT id_barbero AS id, nombre, apellido, especialidad
             FROM barbero
             WHERE activo = 1
             ORDER BY nombre, apellido"
        )->fetchAll();
    }
}
