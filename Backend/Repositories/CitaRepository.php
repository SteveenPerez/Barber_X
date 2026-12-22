<?php
// Guarda citas y consulta horarios disponibles. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/CitaRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de citas.
 */
final class CitaRepository implements CitaRepositoryInterface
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

    // Método barberoActivo: Implementa la operación barberoActivo dentro de esta clase.
    public function barberoActivo(int $idBarbero): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_barbero FROM barbero WHERE id_barbero = :id AND activo = 1");
        $stmt->execute(['id' => $idBarbero]);
        return (bool)$stmt->fetch();
    }

    // Método citaPropiaReprogramable: Implementa la operación citaPropiaReprogramable dentro de esta clase.
    public function citaPropiaReprogramable(int $idCita, int $idCliente): bool
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_cita FROM cita
             WHERE id_cita = :cita AND id_clte = :cliente
               AND LOWER(estado) IN ('pendiente', 'confirmada') AND fecha_hora > NOW()"
        );
        $stmt->execute(['cita' => $idCita, 'cliente' => $idCliente]);
        return (bool)$stmt->fetch();
    }

    // Método obtenerHorasOcupadas: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerHorasOcupadas(int $idBarbero, string $inicio, string $fin, ?int $excluirCitaId = null): array
    {
        $sql = "SELECT DATE_FORMAT(fecha_hora, '%H:%i') AS hora
                FROM cita
                WHERE id_barbero = :barbero
                  AND fecha_hora >= :inicio
                  AND fecha_hora < :fin
                  AND LOWER(estado) <> 'cancelada'";
        $params = ['barbero' => $idBarbero, 'inicio' => $inicio, 'fin' => $fin];

        if ($excluirCitaId !== null) {
            $sql .= " AND id_cita <> :cita";
            $params['cita'] = $excluirCitaId;
        }

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute($params);
        return array_column($stmt->fetchAll(), 'hora');
    }

    // Método listarPorRol: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listarPorRol(string $rol, int $idUsuario): array
    {
        $sql = "SELECT c.id_cita AS id, c.id_barbero, c.fecha_hora, LOWER(c.estado) AS estado, c.notas,
                       COALESCE(c.precio, servicios.precio_calculado, 0) AS precio,
                       COALESCE(servicios.nombres, 'Servicio sin detallar') AS servicio,
                       CONCAT(b.nombre, ' ', b.apellido) AS barbero,
                       cl.nombre AS cliente_nombre, cl.apellido AS cliente_apellido,
                       cl.email AS cliente_email, cl.telefono AS cliente_telefono
                FROM cita c
                INNER JOIN cliente cl ON cl.id_clte = c.id_clte
                INNER JOIN barbero b ON b.id_barbero = c.id_barbero
                LEFT JOIN (
                    SELECT cs.id_cita,
                           GROUP_CONCAT(s.nombre ORDER BY s.nombre SEPARATOR ', ') AS nombres,
                           SUM(COALESCE(cs.precio, s.precio) * COALESCE(cs.cantidad, 1)) AS precio_calculado
                    FROM cita_servicio cs
                    INNER JOIN servicio s ON s.id_serv = cs.id_serv
                    GROUP BY cs.id_cita
                ) servicios ON servicios.id_cita = c.id_cita";

        if ($rol === 'cliente') {
            $stmt = $this->conexion->prepare($sql . " WHERE c.id_clte = :id ORDER BY c.fecha_hora DESC, c.id_cita DESC");
            $stmt->execute(['id' => $idUsuario]);
        } elseif ($rol === 'barbero') {
            $stmt = $this->conexion->prepare($sql . " WHERE c.id_barbero = :id ORDER BY c.fecha_hora DESC, c.id_cita DESC");
            $stmt->execute(['id' => $idUsuario]);
        } else {
            $stmt = $this->conexion->query($sql . " ORDER BY c.fecha_hora DESC, c.id_cita DESC");
        }

        return $stmt->fetchAll();
    }

    // Método obtenerPrecioServicioActivo: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerPrecioServicioActivo(int $idServicio): ?string
    {
        $stmt = $this->conexion->prepare("SELECT precio FROM servicio WHERE id_serv = :id AND activo = 1");
        $stmt->execute(['id' => $idServicio]);
        $row = $stmt->fetch();
        return is_array($row) ? (string)$row['precio'] : null;
    }

    // Método bloquearBarberoActivo: Implementa la operación bloquearBarberoActivo dentro de esta clase.
    public function bloquearBarberoActivo(int $idBarbero): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_barbero FROM barbero WHERE id_barbero = :barbero AND activo = 1 FOR UPDATE");
        $stmt->execute(['barbero' => $idBarbero]);
        return (bool)$stmt->fetch();
    }

    // Método existeTraslape: Comprueba si existe un registro que cumpla la condición.
    public function existeTraslape(int $idBarbero, string $inicio, string $fin, ?int $excluirCitaId = null): bool
    {
        $sql = "SELECT id_cita FROM cita
                WHERE id_barbero = :barbero
                  AND fecha_hora < :fin
                  AND DATE_ADD(fecha_hora, INTERVAL 45 MINUTE) > :inicio
                  AND LOWER(estado) <> 'cancelada'";
        $params = ['barbero' => $idBarbero, 'inicio' => $inicio, 'fin' => $fin];

        if ($excluirCitaId !== null) {
            $sql .= " AND id_cita <> :cita";
            $params['cita'] = $excluirCitaId;
        }

        $stmt = $this->conexion->prepare($sql . " FOR UPDATE");
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    // Método crearCita: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crearCita(int $idCliente, int $idBarbero, string $fechaHora, string $precio, ?string $notas): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO cita (id_clte, id_barbero, fecha_hora, estado, precio, notas)
             VALUES (:cliente, :barbero, :fecha, 'Pendiente', :precio, :notas)"
        );
        $stmt->execute([
            'cliente' => $idCliente,
            'barbero' => $idBarbero,
            'fecha' => $fechaHora,
            'precio' => $precio,
            'notas' => $notas,
        ]);
        return (int)$this->conexion->lastInsertId();
    }

    // Método asociarServicio: Implementa la operación asociarServicio dentro de esta clase.
    public function asociarServicio(int $idCita, int $idServicio, string $precio): void
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO cita_servicio (id_cita, id_serv, cantidad, precio)
             VALUES (:cita, :servicio, 1, :precio)"
        );
        $stmt->execute(['cita' => $idCita, 'servicio' => $idServicio, 'precio' => $precio]);
    }

    // Método obtenerCitaPropiaParaActualizar: Obtiene los datos solicitados desde la fuente correspondiente.
    public function obtenerCitaPropiaParaActualizar(int $idCita, int $idCliente): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_cita, fecha_hora, LOWER(estado) AS estado
             FROM cita
             WHERE id_cita = :cita AND id_clte = :cliente
             FOR UPDATE"
        );
        $stmt->execute(['cita' => $idCita, 'cliente' => $idCliente]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    // Método cancelarCitaPropia: Implementa la operación cancelarCitaPropia dentro de esta clase.
    public function cancelarCitaPropia(int $idCita, int $idCliente): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE cita SET estado = 'Cancelada' WHERE id_cita = :cita AND id_clte = :cliente"
        );
        $stmt->execute(['cita' => $idCita, 'cliente' => $idCliente]);
    }

    // Método reprogramarCitaPropia: Implementa la operación reprogramarCitaPropia dentro de esta clase.
    public function reprogramarCitaPropia(int $idCita, int $idCliente, int $idBarbero, string $fechaHora): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE cita SET id_barbero = :barbero, fecha_hora = :fecha, estado = 'Pendiente'
             WHERE id_cita = :cita AND id_clte = :cliente"
        );
        $stmt->execute([
            'barbero' => $idBarbero,
            'fecha' => $fechaHora,
            'cita' => $idCita,
            'cliente' => $idCliente,
        ]);
    }

    // Método actualizarEstadoAdmin: Actualiza un registro existente con los datos proporcionados.
    public function actualizarEstadoAdmin(int $idCita, string $estadoDb): bool
    {
        $stmt = $this->conexion->prepare("UPDATE cita SET estado = :estado WHERE id_cita = :id");
        $stmt->execute(['estado' => $estadoDb, 'id' => $idCita]);
        return $stmt->rowCount() > 0;
    }

    // Método completarCitasVencidas: Marca automáticamente como completadas las citas cuya duración ya finalizó.
    public function completarCitasVencidas(): int
    {
        $stmt = $this->conexion->prepare(
            "UPDATE cita c
             LEFT JOIN (
                 SELECT cs.id_cita, SUM(COALESCE(s.duracion, 45)) AS duracion_total
                 FROM cita_servicio cs
                 LEFT JOIN servicio s ON s.id_serv = cs.id_serv
                 GROUP BY cs.id_cita
             ) d ON d.id_cita = c.id_cita
             SET c.estado = 'Completada'
             WHERE LOWER(c.estado) IN ('pendiente', 'confirmada')
               AND DATE_ADD(c.fecha_hora, INTERVAL COALESCE(d.duracion_total, 45) MINUTE) <= NOW()"
        );
        $stmt->execute();
        return $stmt->rowCount();
    }

    // Método existeCita: Comprueba si existe un registro que cumpla la condición.
    public function existeCita(int $idCita): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_cita FROM cita WHERE id_cita = :id");
        $stmt->execute(['id' => $idCita]);
        return (bool)$stmt->fetch();
    }

    // Método beginTransaction: Inicia una transacción para agrupar operaciones relacionadas.
    public function beginTransaction(): void
    {
        $this->conexion->beginTransaction();
    }

    // Método commit: Implementa la operación commit dentro de esta clase.
    public function commit(): void
    {
        $this->conexion->commit();
    }

    // Método rollBack: Revierte una transacción activa.
    public function rollBack(): void
    {
        $this->conexion->rollBack();
    }

    // Método inTransaction: Indica si la conexión tiene una transacción activa.
    public function inTransaction(): bool
    {
        return $this->conexion->inTransaction();
    }
}
