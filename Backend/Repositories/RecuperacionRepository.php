<?php
// Implementación PDO/MySQL parametrizada del repositorio de recuperación de contraseñas.

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/RecuperacionRepositoryInterface.php';

final class RecuperacionRepository implements RecuperacionRepositoryInterface
{
    private ConexionBaseDatos $conexion;

    public function __construct(?ConexionBaseDatos $conexion = null)
    {
        $this->conexion = $conexion ?? new ConexionBaseDatos();
    }

    public function getConexion(): ConexionBaseDatos
    {
        return $this->conexion;
    }

    public function buscarCuentaPorEmail(string $email): ?array
    {
        $stmtCliente = $this->conexion->prepare(
            "SELECT id_clte AS id, email
             FROM cliente
             WHERE email = :email AND password_hash IS NOT NULL
             LIMIT 1"
        );
        $stmtCliente->execute(['email' => $email]);
        $cliente = $stmtCliente->fetch();
        if (is_array($cliente)) {
            return ['tipo' => 'cliente', 'id' => (int)$cliente['id'], 'email' => (string)$cliente['email']];
        }

        $stmtBarbero = $this->conexion->prepare(
            "SELECT b.id_barbero AS id, b.email
             FROM barbero b
             INNER JOIN cuenta_barbero cb ON cb.id_barbero = b.id_barbero
             WHERE b.email = :email AND b.activo = 1 AND cb.autorizada_por_admin = 1
             LIMIT 1"
        );
        $stmtBarbero->execute(['email' => $email]);
        $barbero = $stmtBarbero->fetch();
        if (is_array($barbero)) {
            return ['tipo' => 'barbero', 'id' => (int)$barbero['id'], 'email' => (string)$barbero['email']];
        }

        return null;
    }

    public function contarEnviosUltimoMinuto(string $emailHash): int
    {
        $stmt = $this->conexion->prepare(
            "SELECT COUNT(*) AS total
             FROM recuperacion_envio
             WHERE email_hash = :email_hash
               AND creado_en >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)"
        );
        $stmt->execute(['email_hash' => $emailHash]);
        $row = $stmt->fetch();
        return is_array($row) ? (int)$row['total'] : 0;
    }

    public function contarEnviosUltimaHora(string $emailHash): int
    {
        $stmt = $this->conexion->prepare(
            "SELECT COUNT(*) AS total
             FROM recuperacion_envio
             WHERE email_hash = :email_hash
               AND creado_en >= DATE_SUB(NOW(), INTERVAL 1 HOUR)"
        );
        $stmt->execute(['email_hash' => $emailHash]);
        $row = $stmt->fetch();
        return is_array($row) ? (int)$row['total'] : 0;
    }

    public function registrarEnvio(string $emailHash): void
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO recuperacion_envio (email_hash) VALUES (:email_hash)"
        );
        $stmt->execute(['email_hash' => $emailHash]);
    }

    public function anularCodigosActivos(string $emailHash): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE recuperacion_codigo
             SET anulado_en = NOW()
             WHERE email_hash = :email_hash
               AND usado_en IS NULL
               AND anulado_en IS NULL"
        );
        $stmt->execute(['email_hash' => $emailHash]);
    }

    public function crearCodigo(string $emailHash, string $tipoUsuario, int $idUsuario, string $codigoHash, string $expiraEn): int
    {
        $stmt = $this->conexion->prepare(
            "INSERT INTO recuperacion_codigo (email_hash, tipo_usuario, id_usuario, codigo_hash, expira_en)
             VALUES (:email_hash, :tipo_usuario, :id_usuario, :codigo_hash, :expira_en)"
        );
        $stmt->execute([
            'email_hash' => $emailHash,
            'tipo_usuario' => $tipoUsuario,
            'id_usuario' => $idUsuario,
            'codigo_hash' => $codigoHash,
            'expira_en' => $expiraEn,
        ]);
        return (int)$this->conexion->lastInsertId();
    }

    public function obtenerUltimoCodigoActivo(string $emailHash): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_codigo, email_hash, tipo_usuario, id_usuario, codigo_hash, intentos, expira_en, usado_en, anulado_en
             FROM recuperacion_codigo
             WHERE email_hash = :email_hash
             ORDER BY id_codigo DESC
             LIMIT 1"
        );
        $stmt->execute(['email_hash' => $emailHash]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function obtenerCodigoPorId(int $idCodigo): ?array
    {
        $stmt = $this->conexion->prepare(
            "SELECT id_codigo, email_hash, tipo_usuario, id_usuario, codigo_hash, intentos, expira_en, usado_en, anulado_en
             FROM recuperacion_codigo
             WHERE id_codigo = :id_codigo
             LIMIT 1"
        );
        $stmt->execute(['id_codigo' => $idCodigo]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function incrementarIntentos(int $idCodigo): int
    {
        $stmt = $this->conexion->prepare(
            "UPDATE recuperacion_codigo
             SET intentos = intentos + 1,
                 anulado_en = IF(intentos + 1 >= 5, NOW(), anulado_en)
             WHERE id_codigo = :id_codigo"
        );
        $stmt->execute(['id_codigo' => $idCodigo]);

        $stmtRead = $this->conexion->prepare(
            "SELECT intentos FROM recuperacion_codigo WHERE id_codigo = :id_codigo LIMIT 1"
        );
        $stmtRead->execute(['id_codigo' => $idCodigo]);
        $row = $stmtRead->fetch();
        return is_array($row) ? (int)$row['intentos'] : 5;
    }

    public function anularCodigoPorId(int $idCodigo): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE recuperacion_codigo SET anulado_en = NOW() WHERE id_codigo = :id_codigo"
        );
        $stmt->execute(['id_codigo' => $idCodigo]);
    }

    public function marcarCodigoUsado(int $idCodigo): void
    {
        $stmt = $this->conexion->prepare(
            "UPDATE recuperacion_codigo SET usado_en = NOW() WHERE id_codigo = :id_codigo"
        );
        $stmt->execute(['id_codigo' => $idCodigo]);
    }

    public function actualizarPasswordYVersion(string $tipoUsuario, int $idUsuario, string $passwordHash): void
    {
        $sql = $tipoUsuario === 'cliente'
            ? "UPDATE cliente SET password_hash = :password_hash, session_version = session_version + 1 WHERE id_clte = :id"
            : "UPDATE cuenta_barbero SET password_hash = :password_hash, session_version = session_version + 1 WHERE id_barbero = :id";

        $stmt = $this->conexion->prepare($sql);
        $stmt->execute(['password_hash' => $passwordHash, 'id' => $idUsuario]);
    }

    public function beginTransaction(): void
    {
        $this->conexion->beginTransaction();
    }

    public function commit(): void
    {
        $this->conexion->commit();
    }

    public function rollBack(): void
    {
        $this->conexion->rollBack();
    }

    public function inTransaction(): bool
    {
        return $this->conexion->inTransaction();
    }
}
