<?php
// Guarda y consulta servicios de la barberia. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/ServicioRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de servicios.
 */
final class ServicioRepository implements ServicioRepositoryInterface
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

    // Método esBarberoAutorizado: Comprueba que el barbero esté autorizado y activo.
    public function esBarberoAutorizado(int $idBarbero): bool
    {
        $stmt = $this->conexion->prepare(
            "SELECT 1
             FROM cuenta_barbero cb
             INNER JOIN barbero b ON b.id_barbero = cb.id_barbero
             WHERE cb.id_barbero = :id AND cb.autorizada_por_admin = 1 AND b.activo = 1"
        );
        $stmt->execute(['id' => $idBarbero]);
        return (bool)$stmt->fetch();
    }

    // Método listar: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listar(bool $soloActivos): array
    {
        $sql = "SELECT id_serv AS id, nombre, descripcion, precio, duracion, activo FROM servicio";
        if ($soloActivos) {
            $sql .= " WHERE activo = 1";
        }
        $sql .= " ORDER BY activo DESC,
            CASE nombre
                WHEN 'Corte clásico a tijera o máquina' THEN 1
                WHEN 'Corte fade (degradado)' THEN 2
                WHEN 'Perfilado y diseño de barba' THEN 3
                WHEN 'Afeitado clásico con navaja' THEN 4
                WHEN 'Corte + barba' THEN 5
                ELSE 6
            END,
            nombre";

        return $this->conexion->query($sql)->fetchAll();
    }

    // Método existeNombre: Comprueba si existe un registro que cumpla la condición.
    public function existeNombre(string $nombre, ?int $excluirId = null): bool
    {
        $sql = "SELECT id_serv FROM servicio WHERE nombre = :nombre";
        $params = ['nombre' => $nombre];

        if ($excluirId !== null) {
            $sql .= " AND id_serv <> :id";
            $params['id'] = $excluirId;
        }

        $stmt = $this->conexion->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(array $datos): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO servicio (nombre, descripcion, precio, duracion, activo)
             VALUES (:nombre, :descripcion, :precio, :duracion, :activo)"
        );
        $stmt->execute($datos);
        return (int)$this->conexion->lastInsertId();
    }

    // Método actualizar: Actualiza un registro existente con los datos proporcionados.
    public function actualizar(int $id, array $datos): bool
    {
        $datos['id'] = $id;
        $stmt = $this->conexion->prepare(
            "UPDATE servicio
             SET nombre = :nombre, descripcion = :descripcion, precio = :precio,
                 duracion = :duracion, activo = :activo
             WHERE id_serv = :id"
        );
        $stmt->execute($datos);
        return $stmt->rowCount() > 0;
    }

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_serv FROM servicio WHERE id_serv = :id");
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetch();
    }
}
