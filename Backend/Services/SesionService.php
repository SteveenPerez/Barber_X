<?php
// Gestiona el acceso, registro y cierre de sesion. POO: encapsulamiento del repositorio privado (linea 16) y abstraccion por interfaz (constructor linea 19).

declare(strict_types=1);

require_once __DIR__ . '/../Config/EnvLoader.php';
require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/LoginRateLimiter.php';
require_once __DIR__ . '/../Repositories/SesionRepositoryInterface.php';

/**
 * Servicio de negocio para autenticación, registro y consulta de sesión.
 */
final class SesionService
{
    private SesionRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(SesionRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $body): void
    {
        if ($metodo === 'GET') {
            $this->manejarGet();
        }

        if ($metodo !== 'POST') {
            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST']);
        }

        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }

        $accion = (string)($body['accion'] ?? '');

        if ($accion === 'logout') {
            $this->manejarLogout();
        }

        if ($accion === 'login') {
            $this->manejarLogin($body);
        }

        if ($accion === 'registro') {
            $this->manejarRegistro($body);
        }

        $this->responder(400, ['error' => 'La acción solicitada no es válida.']);
    }

    // Método manejarGet: Gestiona una parte específica de la operación y devuelve su respuesta.
    private function manejarGet(): void
    {
        $usuario = $_SESSION['usuario'] ?? null;
        if (is_array($usuario) && in_array($usuario['rol'] ?? '', ['cliente', 'barbero'], true)) {
            try {
                if (($usuario['rol'] ?? '') === 'barbero' && !$this->repository->esBarberoAutorizado((int)$usuario['id'])) {
                    unset($_SESSION['usuario']);
                    $usuario = null;
                } else {
                    $versionActual = $this->repository->obtenerSessionVersion((string)$usuario['rol'], (int)$usuario['id']);
                    if ($versionActual === null || $versionActual !== (int)($usuario['session_version'] ?? 1)) {
                        unset($_SESSION['usuario']);
                        $usuario = null;
                    }
                }
            } catch (PDOException $error) {
                $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
                CalidadLogger::registrarError($conexion, 'Verificación de sesión', 'Error al verificar la sesión en BARBER X: ' . $error->getMessage());
                if (($usuario['rol'] ?? '') === 'barbero') {
                    $this->responder(500, ['error' => 'No fue posible verificar la autorización de la cuenta.']);
                }
            }
        }
        $this->responder(200, [
            'usuario' => $usuario,
            'csrf_token' => $_SESSION['csrf_token'] ?? null,
        ]);
    }

    // Método manejarLogout: Gestiona una parte específica de la operación y devuelve su respuesta.
    private function manejarLogout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            if (ini_get('session.use_cookies')) {
                $cookie = session_get_cookie_params();
                setcookie(session_name(), '', [
                    'expires' => time() - 42000,
                    'path' => $cookie['path'],
                    'domain' => $cookie['domain'],
                    'secure' => $cookie['secure'],
                    'httponly' => $cookie['httponly'],
                    'samesite' => $cookie['samesite'],
                ]);
            }
            session_destroy();
        }
        $this->responder(200, ['mensaje' => 'Sesión cerrada.']);
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function manejarLogin(array $datos): void
    {
        $identificador = trim((string)($datos['identificador'] ?? ''));
        $contrasena = (string)($datos['contrasena'] ?? '');
        if ($identificador === '' || $contrasena === '') {
            $this->responder(422, ['error' => 'Escribe tu usuario o correo y tu contraseña.']);
        }

        if (LoginRateLimiter::estaBloqueado($identificador)) {
            $this->responder(429, ['error' => 'Demasiados intentos fallidos. Espera 15 minutos antes de volver a intentar.']);
        }

        $adminUser = EnvLoader::get('ADMIN_USER', 'admin');
        $adminHash = EnvLoader::get('ADMIN_PASSWORD_HASH', '');
        if ($identificador === $adminUser && $adminHash !== '' && password_verify($contrasena, $adminHash)) {
            LoginRateLimiter::limpiar($identificador);
            $this->iniciarSesion([
                'id' => 0,
                'rol' => 'admin',
                'nombre' => 'Administrador',
                'apellido' => '',
            ]);
        }

        try {
            $cliente = $this->repository->buscarClientePorEmail($identificador);
            if ($cliente && (string)$cliente['password_hash'] !== '' && $this->verificarContrasenaYActualizar(
                (string)$cliente['password_hash'],
                $contrasena,
                'cliente',
                (int)$cliente['id']
            )) {
                $this->iniciarSesion([
                    'id' => $cliente['id'],
                    'rol' => 'cliente',
                    'nombre' => $cliente['nombre'],
                    'apellido' => $cliente['apellido'],
                    'session_version' => (int)($cliente['session_version'] ?? 1),
                ]);
            }

            $barbero = $this->repository->buscarBarberoPorEmail($identificador);
            if (
                !$barbero
                || (string)$barbero['password_hash'] === ''
                || !$this->verificarContrasenaYActualizar(
                    (string)$barbero['password_hash'],
                    $contrasena,
                    'barbero',
                    (int)$barbero['id']
                )
            ) {
                LoginRateLimiter::registrarFallo($identificador);
                $this->responder(401, ['error' => 'Correo o contraseña incorrectos.']);
            }
            LoginRateLimiter::limpiar($identificador);

            $this->iniciarSesion([
                'id' => $barbero['id'],
                'rol' => 'barbero',
                'nombre' => $barbero['nombre'],
                'apellido' => $barbero['apellido'],
                'session_version' => (int)($barbero['session_version'] ?? 1),
            ]);
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Inicio de sesión', 'Error al iniciar sesión en BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible iniciar sesión. Verifica la base de datos.']);
        }
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function manejarRegistro(array $datos): void
    {
        if (($datos['rol'] ?? 'cliente') !== 'cliente') {
            $this->responder(403, ['error' => 'Las cuentas de barbero solo pueden ser creadas por el administrador.']);
        }

        if (trim((string)($datos['acepta_terminos'] ?? '')) !== '1') {
            $this->responder(422, ['error' => 'Debes aceptar los Términos y Condiciones y la Política de Tratamiento de Datos Personales para crear tu cuenta.']);
        }

        $nombre = trim((string)($datos['nombre'] ?? ''));
        $apellido = trim((string)($datos['apellido'] ?? ''));
        $telefono = trim((string)($datos['telefono'] ?? ''));
        $email = trim((string)($datos['email'] ?? ''));
        $contrasena = (string)($datos['contrasena'] ?? '');

        if ($nombre === '' || $apellido === '' || $telefono === '' || $email === '' || $contrasena === '') {
            $this->responder(422, ['error' => 'Completa todos los campos para crear tu cuenta.']);
        }

        $longitud = static fn(string $valor): int => function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
        if ($longitud($nombre) > 50 || $longitud($apellido) > 50 || $longitud($telefono) > 20 || $longitud($email) > 100) {
            $this->responder(422, ['error' => 'Revisa la longitud de los datos ingresados.']);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responder(422, ['error' => 'Escribe un correo electrónico válido.']);
        }
        if (strlen($contrasena) < 8) {
            $this->responder(422, ['error' => 'La contraseña debe tener al menos 8 caracteres.']);
        }

        try {
            $this->repository->beginTransaction();

            if ($this->repository->existeBarberoPorEmail($email)) {
                $this->repository->rollBack();
                $this->responder(409, ['error' => 'Ese correo está reservado para un barbero. Contacta al administrador para crear tu cuenta.']);
            }

            $cliente = $this->repository->buscarClienteParaRegistro($email);
            $hash = password_hash($contrasena, PASSWORD_DEFAULT);

            if ($cliente) {
                if (!empty($cliente['password_hash'])) {
                    $this->repository->rollBack();
                    $this->responder(409, ['error' => 'Ya existe una cuenta con ese correo. Inicia sesión o usa otro correo.']);
                }
                $idCliente = (int)$cliente['id_clte'];
                $this->repository->actualizarClienteRegistro($idCliente, $nombre, $apellido, $telefono, $hash);
            } else {
                $idCliente = $this->repository->crearClienteRegistro($nombre, $apellido, $telefono, $email, $hash);
            }

            $this->repository->commit();

            $this->iniciarSesion([
                'id' => $idCliente,
                'rol' => 'cliente',
                'nombre' => $nombre,
                'apellido' => $apellido,
                'session_version' => 1,
            ]);
        } catch (PDOException $error) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            if ($error->getCode() === '23000') {
                $this->responder(409, ['error' => 'Ya existe una cuenta con ese correo.']);
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Registro de cliente', 'Error al registrar cuenta de cliente en BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible crear la cuenta. Verifica la base de datos.']);
        }
    }

    // Método verificarContrasenaYActualizar: Implementa la operación verificarContrasenaYActualizar dentro de esta clase.
    private function verificarContrasenaYActualizar(string $almacenada, string $ingresada, string $tipo, int $id): bool
    {
        $esHash = password_get_info($almacenada)['algo'] !== null;
        $valida = $esHash ? password_verify($ingresada, $almacenada) : hash_equals($almacenada, $ingresada);
        if (!$valida || $esHash) {
            return $valida;
        }

        $hash = password_hash($ingresada, PASSWORD_DEFAULT);
        $this->repository->actualizarPasswordHash($tipo, $id, $hash);
        return true;
    }

    /**
     * @param array<string, mixed> $usuario
     */
    private function iniciarSesion(array $usuario): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['expira_en'] = time() + 28800;
        $_SESSION['usuario'] = [
            'rol' => $usuario['rol'],
            'nombre' => $usuario['nombre'],
            'apellido' => $usuario['apellido'],
            'id' => (int)$usuario['id'],
            'session_version' => (int)($usuario['session_version'] ?? 1),
        ];
        $this->responder(200, [
            'usuario' => $_SESSION['usuario'],
            'csrf_token' => $_SESSION['csrf_token'],
        ]);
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
