<?php
// Busca cuentas y guarda datos de acceso. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento con conexion privada (linea 14).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/SesionRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de sesiones.
 */
final class SesionRepository implements SesionRepositoryInterface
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

    // Método buscarClientePorEmail: Busca coincidencias según los criterios recibidos.
    public function buscarClientePorEmail(string $email): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_clte AS id, nombre, apellido, password_hash, session_version
             FROM cliente
             WHERE email = :email AND password_hash IS NOT NULL
             LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    // Método buscarBarberoPorEmail: Busca coincidencias según los criterios recibidos.
    public function buscarBarberoPorEmail(string $email): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT b.id_barbero AS id, b.nombre, b.apellido, cb.password_hash, cb.session_version
             FROM barbero b
             INNER JOIN cuenta_barbero cb ON cb.id_barbero = b.id_barbero
             WHERE b.email = :email AND b.activo = 1 AND cb.autorizada_por_admin = 1
             LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    // Método actualizarPasswordHash: Actualiza un registro existente con los datos proporcionados.
    public function actualizarPasswordHash(string $tipo, int $id, string $hash): void
    {
        $sql = $tipo === 'cliente'
            ? "UPDATE cliente SET password_hash = :password_hash WHERE id_clte = :id"
            : "UPDATE cuenta_barbero SET password_hash = :password_hash WHERE id_barbero = :id";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['password_hash' => $hash, 'id' => $id]);
    }

    // Método obtenerSessionVersion: Consulta la versión vigente de sesión para invalidar sesiones antiguas.
    public function obtenerSessionVersion(string $tipo, int $id): ?int
    {
        $sql = $tipo === 'cliente'
            ? "SELECT session_version FROM cliente WHERE id_clte = :id LIMIT 1"
            : "SELECT session_version FROM cuenta_barbero WHERE id_barbero = :id LIMIT 1";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return is_array($row) ? (int)$row['session_version'] : null;
    }

    // Método existeBarberoPorEmail: Comprueba si existe un registro que cumpla la condición.
    public function existeBarberoPorEmail(string $email): bool
    {
        $stmt = $this->conexion->prepare("SELECT id_barbero FROM barbero WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return (bool)$stmt->fetch();
    }

    // Método buscarClienteParaRegistro: Busca coincidencias según los criterios recibidos.
    public function buscarClienteParaRegistro(string $email): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_clte, password_hash FROM cliente
             WHERE email = :email
             ORDER BY (password_hash IS NOT NULL) DESC, id_clte
             LIMIT 1"
        );
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    // Método actualizarClienteRegistro: Actualiza un registro existente con los datos proporcionados.
    public function actualizarClienteRegistro(int $id, string $nombre, string $apellido, string $telefono, string $hash): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE cliente SET nombre = :nombre, apellido = :apellido, telefono = :telefono,
                password_hash = :password_hash
             WHERE id_clte = :id"
        );
        $stmt->execute([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'telefono' => $telefono,
            'password_hash' => $hash,
            'id' => $id,
        ]);
    }

    // Método crearClienteRegistro: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crearClienteRegistro(string $nombre, string $apellido, string $telefono, string $email, string $hash): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO cliente (nombre, apellido, telefono, email, password_hash)
             VALUES (:nombre, :apellido, :telefono, :email, :password_hash)"
        );
        $stmt->execute([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'telefono' => $telefono,
            'email' => $email,
            'password_hash' => $hash,
        ]);
        return (int)$this->conexion->lastInsertId();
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
