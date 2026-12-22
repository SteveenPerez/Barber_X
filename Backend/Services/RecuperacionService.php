<?php
// Servicio de negocio para la recuperación de contraseña con códigos de 6 dígitos hasheados,
// expiración a 10 min, máx. 5 intentos, límites de reenvío 1/min y 5/h, y cierre de otras sesiones.

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/SmtpMailer.php';
require_once __DIR__ . '/../Repositories/RecuperacionRepositoryInterface.php';

final class RecuperacionService
{
    private const MAX_INTENTOS = 5;
    private const MAX_ENVIOS_MINUTO = 1;
    private const MAX_ENVIOS_HORA = 5;
    private const MINUTOS_EXPIRACION = 10;
    private const MENSAJE_NEUTRO = 'Si el correo está registrado, recibirás un código.';

    private RecuperacionRepositoryInterface $repository;
    private SmtpMailer $mailer;

    public function __construct(RecuperacionRepositoryInterface $repository, ?SmtpMailer $mailer = null)
    {
        $this->repository = $repository;
        $this->mailer = $mailer ?? new SmtpMailer();
    }

    /**
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $body): void
    {
        if ($metodo === 'GET') {
            $this->manejarEstado();
        }

        if ($metodo !== 'POST') {
            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST']);
        }

        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }

        $accion = (string)($body['accion'] ?? '');

        if ($accion === 'estado') {
            $this->manejarEstado();
        }
        if ($accion === 'solicitar' || $accion === 'reenviar') {
            $this->manejarSolicitud($body);
        }
        if ($accion === 'verificar') {
            $this->manejarVerificacion($body);
        }
        if ($accion === 'restablecer') {
            $this->manejarRestablecimiento($body);
        }

        $this->responder(400, ['error' => 'La acción solicitada no es válida.']);
    }

    private function manejarEstado(): void
    {
        $reset = $_SESSION['password_reset'] ?? null;
        $verificado = is_array($reset)
            && !empty($reset['verificado'])
            && !empty($reset['id_codigo'])
            && (int)($reset['expira_ts'] ?? 0) >= time();

        $this->responder(200, ['verificado' => $verificado]);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function manejarSolicitud(array $body): void
    {
        $email = strtolower(trim((string)($body['email'] ?? '')));
        if ($email === '' || strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responder(422, ['error' => 'Ingresa un correo electrónico válido.']);
        }

        $emailHash = hash('sha256', $email);

        try {
            // Los límites de reenvío se aplican igual exista o no el correo para no revelar cuentas.
            if ($this->repository->contarEnviosUltimoMinuto($emailHash) >= self::MAX_ENVIOS_MINUTO) {
                $this->responder(429, ['error' => 'Espera 1 minuto antes de solicitar otro código.']);
            }
            if ($this->repository->contarEnviosUltimaHora($emailHash) >= self::MAX_ENVIOS_HORA) {
                $this->responder(429, ['error' => 'Alcanzaste el límite de 5 solicitudes por hora. Intenta más tarde.']);
            }

            $this->repository->registrarEnvio($emailHash);
            $this->repository->anularCodigosActivos($emailHash);
            unset($_SESSION['password_reset']);

            $cuenta = $this->repository->buscarCuentaPorEmail($email);
            if ($cuenta !== null) {
                $codigo = str_pad((string)random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                $codigoHash = password_hash($codigo, PASSWORD_DEFAULT);
                $expiraEn = date('Y-m-d H:i:s', time() + self::MINUTOS_EXPIRACION * 60);

                $this->repository->crearCodigo(
                    $emailHash,
                    $cuenta['tipo'],
                    (int)$cuenta['id'],
                    $codigoHash,
                    $expiraEn
                );

                try {
                    $this->mailer->enviarCodigoRecuperacion($cuenta['email'], $codigo);
                } catch (Throwable $mailError) {
                    $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
                    CalidadLogger::registrarError(
                        $conexion,
                        'Envío SMTP recuperación',
                        'No se pudo enviar código de recuperación: ' . $mailError->getMessage()
                    );
                }
            }

            $this->responder(200, ['mensaje' => self::MENSAJE_NEUTRO]);
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Recuperación de contraseña', 'Error BD al solicitar código: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible procesar la solicitud. Intenta nuevamente.']);
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    private function manejarVerificacion(array $body): void
    {
        $email = strtolower(trim((string)($body['email'] ?? '')));
        $codigo = trim((string)($body['codigo'] ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->responder(422, ['error' => 'El correo electrónico no es válido.']);
        }
        if (!preg_match('/^\d{6}$/', $codigo)) {
            $this->responder(422, ['error' => 'Ingresa el código numérico de 6 dígitos.']);
        }

        $emailHash = hash('sha256', $email);

        try {
            $registro = $this->repository->obtenerUltimoCodigoActivo($emailHash);
            if ($registro === null) {
                $this->responder(400, ['error' => 'Código incorrecto o no solicitado. Pide un código nuevo.']);
            }
            if (!empty($registro['usado_en'])) {
                $this->responder(400, ['error' => 'Este código ya fue utilizado. Solicita uno nuevo.']);
            }
            if (!empty($registro['anulado_en'])) {
                $intentosPrevios = (int)($registro['intentos'] ?? 0);
                if ($intentosPrevios >= self::MAX_INTENTOS) {
                    $this->responder(400, ['error' => 'Código agotado tras 5 intentos fallidos. Solicita un código nuevo.']);
                }
                $this->responder(400, ['error' => 'Este código fue anulado. Usa el código más reciente o solicita uno nuevo.']);
            }

            $expiraTs = strtotime((string)$registro['expira_en']);
            if ($expiraTs === false || $expiraTs < time()) {
                $this->repository->anularCodigoPorId((int)$registro['id_codigo']);
                $this->responder(400, ['error' => 'El código ha vencido (válido por 10 minutos). Solicita uno nuevo.']);
            }

            if ((int)$registro['intentos'] >= self::MAX_INTENTOS) {
                $this->repository->anularCodigoPorId((int)$registro['id_codigo']);
                $this->responder(400, ['error' => 'Código agotado tras 5 intentos fallidos. Solicita un código nuevo.']);
            }

            if (!password_verify($codigo, (string)$registro['codigo_hash'])) {
                $nuevosIntentos = $this->repository->incrementarIntentos((int)$registro['id_codigo']);
                $restantes = max(0, self::MAX_INTENTOS - $nuevosIntentos);
                if ($restantes === 0) {
                    $this->responder(400, ['error' => 'Código agotado tras 5 intentos fallidos. Solicita un código nuevo.']);
                }
                $this->responder(400, ['error' => "Código incorrecto. Te quedan {$restantes} intento(s)."]);
            }

            $_SESSION['password_reset'] = [
                'verificado' => true,
                'id_codigo' => (int)$registro['id_codigo'],
                'email_hash' => $emailHash,
                'tipo_usuario' => (string)$registro['tipo_usuario'],
                'id_usuario' => (int)$registro['id_usuario'],
                'expira_ts' => $expiraTs,
            ];

            $this->responder(200, ['mensaje' => 'Código verificado. Ahora define tu nueva contraseña.']);
        } catch (PDOException $error) {
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Recuperación de contraseña', 'Error BD al verificar código: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible verificar el código. Intenta nuevamente.']);
        }
    }

    /**
     * @param array<string, mixed> $body
     */
    private function manejarRestablecimiento(array $body): void
    {
        $reset = $_SESSION['password_reset'] ?? null;
        if (!is_array($reset) || empty($reset['verificado']) || empty($reset['id_codigo'])) {
            $this->responder(403, ['error' => 'Debes verificar un código válido antes de cambiar tu contraseña.']);
        }
        if ((int)($reset['expira_ts'] ?? 0) < time()) {
            unset($_SESSION['password_reset']);
            $this->responder(400, ['error' => 'La verificación venció. Solicita un código nuevo.']);
        }

        $nueva = (string)($body['contrasena'] ?? '');
        $confirmar = (string)($body['confirmar_contrasena'] ?? '');

        if (strlen($nueva) < 8 || trim($nueva) === '') {
            $this->responder(422, ['error' => 'La nueva contraseña debe tener al menos 8 caracteres.']);
        }
        if ($nueva !== $confirmar) {
            $this->responder(422, ['error' => 'Las contraseñas no coinciden.']);
        }

        try {
            $this->repository->beginTransaction();

            $registro = $this->repository->obtenerCodigoPorId((int)$reset['id_codigo']);
            if ($registro === null || !empty($registro['usado_en']) || !empty($registro['anulado_en'])) {
                $this->repository->rollBack();
                unset($_SESSION['password_reset']);
                $this->responder(400, ['error' => 'Este código ya no es válido o ya fue utilizado. Solicita uno nuevo.']);
            }
            $expiraTs = strtotime((string)$registro['expira_en']);
            if ($expiraTs === false || $expiraTs < time()) {
                $this->repository->anularCodigoPorId((int)$registro['id_codigo']);
                $this->repository->commit();
                unset($_SESSION['password_reset']);
                $this->responder(400, ['error' => 'El código ha vencido. Solicita uno nuevo.']);
            }

            $hash = password_hash($nueva, PASSWORD_DEFAULT);
            $this->repository->actualizarPasswordYVersion(
                (string)$registro['tipo_usuario'],
                (int)$registro['id_usuario'],
                $hash
            );
            $this->repository->marcarCodigoUsado((int)$registro['id_codigo']);
            $this->repository->anularCodigosActivos((string)$registro['email_hash']);

            $this->repository->commit();

            // Limpia estado de recuperación y cualquier sesión previa en este navegador.
            unset($_SESSION['password_reset'], $_SESSION['usuario']);

            $this->responder(200, ['mensaje' => 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.']);
        } catch (PDOException $error) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Recuperación de contraseña', 'Error BD al restablecer contraseña: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible actualizar la contraseña. Intenta nuevamente.']);
        }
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
