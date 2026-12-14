<?php
// Guarda y consulta clientes y barberos. POO: abstraccion y polimorfismo en la interfaz (linea 12); encapsulamiento en la conexion privada (linea 27).

declare(strict_types=1);

require_once __DIR__ . '/ConexionBaseDatos.php';
require_once __DIR__ . '/PersonaRepositoryInterface.php';

/**
 * Implementación PDO/MySQL del repositorio de personas (clientes y barberos).
 */
final class PersonaRepository implements PersonaRepositoryInterface
{
    private const TIPOS = [
        'clientes' => [
            'tabla' => 'cliente',
            'id' => 'id_clte',
            'campos' => 'nombre, apellido, telefono, email',
        ],
        'barberos' => [
            'tabla' => 'barbero',
            'id' => 'id_barbero',
            'campos' => 'nombre, apellido, telefono, email, especialidad, activo',
        ],
    ];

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

    // Método listar: Consulta los registros disponibles y aplica los filtros requeridos.
    public function listar(string $tipo): array
    {
        $config = self::TIPOS[$tipo];
        $idCampo = $config['id'];

        if ($tipo === 'barberos') {
            $sql = "SELECT b.id_barbero AS id, b.nombre, b.apellido, b.telefono, b.email,
                           b.especialidad, b.activo,
                           EXISTS (
                               SELECT 1 FROM cuenta_barbero cb
                               WHERE cb.id_barbero = b.id_barbero AND cb.autorizada_por_admin = 1
                           ) AS tiene_cuenta
                    FROM barbero b";
        } else {
            $sql = "SELECT {$idCampo} AS id, {$config['campos']} FROM {$config['tabla']}";
        }

        return $this->conexion->query($sql . " ORDER BY {$idCampo} DESC")->fetchAll();
    }

    // Método existeEmailEnCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnCategoria(string $tipo, string $email, ?int $excluirId = null): bool
    {
        $config = self::TIPOS[$tipo];
        $sql = "SELECT {$config['id']} FROM {$config['tabla']} WHERE email = :email";
        $params = ['email' => $email];

        if ($excluirId !== null) {
            $sql .= " AND {$config['id']} <> :id";
            $params['id'] = $excluirId;
        }

        $stmt = $this->conexion->prepare($sql . " LIMIT 1");
        $stmt->execute($params);
        return (bool)$stmt->fetch();
    }

    // Método existeEmailEnOtraCategoria: Comprueba si existe un registro que cumpla la condición.
    public function existeEmailEnOtraCategoria(string $tipo, string $email): bool
    {
        $tabla = $tipo === 'clientes' ? 'barbero' : 'cliente';
        $stmt = $this->conexion->prepare("SELECT 1 FROM {$tabla} WHERE email = :email LIMIT 1");
        $stmt->execute(['email' => $email]);
        return (bool)$stmt->fetch();
    }

    // Método tieneCuentaBarberoAutorizada: Implementa la operación tieneCuentaBarberoAutorizada dentro de esta clase.
    public function tieneCuentaBarberoAutorizada(int $idBarbero): bool
    {
        $stmt = $this->conexion->prepare(
            "SELECT 1 FROM cuenta_barbero WHERE id_barbero = :id AND autorizada_por_admin = 1"
        );
        $stmt->execute(['id' => $idBarbero]);
        return (bool)$stmt->fetch();
    }

    // Método crear: Crea un nuevo registro y devuelve el resultado correspondiente.
    public function crear(string $tipo, array $persona, string $passwordHash = ''): int
    {
        $parametros = [
            'nombre' => $persona['nombre'],
            'apellido' => $persona['apellido'],
            'telefono' => $persona['telefono'],
            'email' => $persona['email'],
        ];

        if ($tipo === 'clientes') {
            $stmt = $this->conexion->prepare(
                "INSERT INTO cliente (nombre, apellido, telefono, email)
                 VALUES (:nombre, :apellido, :telefono, :email)"
            );
        } else {
            $stmt = $this->conexion->prepare(
                "INSERT INTO barbero (nombre, apellido, telefono, email, especialidad, activo)
                 VALUES (:nombre, :apellido, :telefono, :email, :especialidad, :activo)"
            );
            $parametros['especialidad'] = $persona['especialidad'];
            $parametros['activo'] = $persona['activo'];
        }

        $stmt->execute($parametros);
        $id = (int)$this->conexion->lastInsertId();

        if ($tipo === 'barberos') {
            $crearCuenta = $this->conexion->prepare(
                "INSERT INTO cuenta_barbero (id_barbero, password_hash, autorizada_por_admin)
                 VALUES (:id, :password_hash, 1)"
            );
            $crearCuenta->execute([
                'id' => $id,
                'password_hash' => $passwordHash,
            ]);
        }

        return $id;
    }

    // Método actualizar: Actualiza un registro existente con los datos proporcionados.
    public function actualizar(string $tipo, int $id, array $persona, string $passwordHash = ''): bool
    {
        $parametros = [
            'nombre' => $persona['nombre'],
            'apellido' => $persona['apellido'],
            'telefono' => $persona['telefono'],
            'email' => $persona['email'],
            'id' => $id,
        ];

        if ($tipo === 'clientes') {
            $stmt = $this->conexion->prepare(
                "UPDATE cliente SET nombre = :nombre, apellido = :apellido, telefono = :telefono, email = :email
                 WHERE id_clte = :id"
            );
        } else {
            $stmt = $this->conexion->prepare(
                "UPDATE barbero
                 SET nombre = :nombre, apellido = :apellido, telefono = :telefono, email = :email,
                     especialidad = :especialidad, activo = :activo
                 WHERE id_barbero = :id"
            );
            $parametros['especialidad'] = $persona['especialidad'];
            $parametros['activo'] = $persona['activo'];
        }

        $stmt->execute($parametros);
        $actualizado = $stmt->rowCount() > 0;

        if ($tipo === 'barberos' && $passwordHash !== '') {
            $actualizarCuenta = $this->conexion->prepare(
                "INSERT INTO cuenta_barbero (id_barbero, password_hash, autorizada_por_admin)
                 VALUES (:id, :password_hash, 1)
                 ON DUPLICATE KEY UPDATE password_hash = VALUES(password_hash), autorizada_por_admin = 1"
            );
            $actualizarCuenta->execute([
                'id' => $id,
                'password_hash' => $passwordHash,
            ]);
        }

        return $actualizado;
    }

    // Método existePorId: Comprueba si existe un registro que cumpla la condición.
    public function existePorId(string $tipo, int $id): bool
    {
        $config = self::TIPOS[$tipo];
        $stmt = $this->conexion->prepare("SELECT {$config['id']} FROM {$config['tabla']} WHERE {$config['id']} = :id");
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetch();
    }

    // Método eliminar: Elimina el registro indicado y confirma la operación.
    public function eliminar(string $tipo, int $id): bool
    {
        $config = self::TIPOS[$tipo];
        $stmt = $this->conexion->prepare("DELETE FROM {$config['tabla']} WHERE {$config['id']} = :id");
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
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
