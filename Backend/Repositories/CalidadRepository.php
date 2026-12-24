<?php
// Guarda y consulta reportes de calidad. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/CalidadRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de calidad.
 */
final class CalidadRepository implements CalidadRepositoryInterface
{
    private ConexionBaseDatos $conexion;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(?ConexionBaseDatos $conexion = null)
    {
        $this->conexion = $conexion ?? new ConexionBaseDatos();
    }

    // Método asegurarTabla: Implementa la operación asegurarTabla dentro de esta clase.
    public function asegurarTabla(): void
    {
        $this->conexion->exec(
            "CREATE TABLE IF NOT EXISTS registro_calidad (
                id_registro BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                tipo ENUM('error', 'sugerencia') NOT NULL,
                origen ENUM('aplicacion', 'cliente', 'administrador') NOT NULL,
                titulo VARCHAR(120) NOT NULL,
                detalle TEXT NOT NULL,
                severidad ENUM('baja', 'media', 'alta', 'critica') NOT NULL DEFAULT 'media',
                estado ENUM('nuevo', 'en_revision', 'en_proceso', 'resuelto', 'descartado') NOT NULL DEFAULT 'nuevo',
                id_cliente INT DEFAULT NULL,
                creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                actualizado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (id_registro),
                KEY registro_calidad_estado_fecha_idx (estado, creado_en),
                KEY registro_calidad_tipo_fecha_idx (tipo, creado_en),
                CONSTRAINT registro_calidad_cliente_fk FOREIGN KEY (id_cliente)
                    REFERENCES cliente (id_clte) ON DELETE SET NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    // Método listarRegistros: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listarRegistros(): array
    {
        return $this->conexion->query(
            "SELECT r.id_registro AS id, r.tipo, r.origen, r.titulo, r.detalle, r.severidad, r.estado,
                    r.creado_en, r.actualizado_en, r.id_cliente,
                    CASE WHEN r.id_cliente IS NULL THEN NULL
                         ELSE CONCAT(c.nombre, ' ', c.apellido) END AS cliente
             FROM registro_calidad r
             LEFT JOIN cliente c ON c.id_clte = r.id_cliente
             ORDER BY r.creado_en DESC, r.id_registro DESC
             LIMIT 200"
        )->fetchAll();
    }

    // Método obtenerResumen: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerResumen(): array
    {
        $resumen = $this->conexion->query(
            "SELECT COUNT(*) AS total,
                    SUM(tipo = 'error' AND estado NOT IN ('resuelto', 'descartado')) AS errores_abiertos,
                    SUM(tipo = 'sugerencia' AND estado NOT IN ('resuelto', 'descartado')) AS sugerencias_pendientes,
                    SUM(estado = 'resuelto') AS resueltos
             FROM registro_calidad"
        )->fetch();

        return [
            'total' => (int)($resumen['total'] ?? 0),
            'errores_abiertos' => (int)($resumen['errores_abiertos'] ?? 0),
            'sugerencias_pendientes' => (int)($resumen['sugerencias_pendientes'] ?? 0),
            'resueltos' => (int)($resumen['resueltos'] ?? 0),
        ];
    }

    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(array $datos): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO registro_calidad (tipo, origen, titulo, detalle, severidad, id_cliente)
             VALUES (:tipo, :origen, :titulo, :detalle, :severidad, :id_cliente)"
        );
        $stmt->execute($datos);
        return (int)$this->conexion->lastInsertId();
    }

    // Método actualizarEstado: Actualiza un registro existente con los datos proporcionados.
    public function actualizarEstado(int $id, string $estado): bool
    {
        $stmt = $this->conexion->prepare("UPDATE registro_calidad SET estado = :estado WHERE id_registro = :id");
        $stmt->execute(['estado' => $estado, 'id' => $id]);
        return $stmt->rowCount() > 0;
    }

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(int $id): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_registro FROM registro_calidad WHERE id_registro = :id");
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetch();
    }
}
