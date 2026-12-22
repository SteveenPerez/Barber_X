<?php
// Cliente SMTP nativo en PHP (STARTTLS/SSL + AUTH LOGIN) para enviar códigos de recuperación sin dependencias externas.

declare(strict_types=1);

require_once __DIR__ . '/../Config/EnvLoader.php';

final class SmtpMailer
{
    public function enviarCodigoRecuperacion(string $destinatario, string $codigo): void
    {
        $host = trim((string)EnvLoader::get('SMTP_HOST', ''));
        $port = (int)EnvLoader::get('SMTP_PORT', '587');
        $user = trim((string)EnvLoader::get('SMTP_USER', ''));
        $pass = (string)EnvLoader::get('SMTP_PASS', '');
        $encryption = strtolower(trim((string)EnvLoader::get('SMTP_ENCRYPTION', 'tls')));
        $fromEmail = trim((string)EnvLoader::get('SMTP_FROM_EMAIL', $user));
        $fromName = trim((string)EnvLoader::get('SMTP_FROM_NAME', 'BARBER X'));

        if ($host === '' || $port <= 0 || $fromEmail === '') {
            throw new RuntimeException('Configuración SMTP incompleta en .env (SMTP_HOST, SMTP_PORT, SMTP_FROM_EMAIL).');
        }

        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $socket = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
        if (!is_resource($socket)) {
            throw new RuntimeException("No se pudo conectar al servidor SMTP ({$errno}): {$errstr}");
        }

        stream_set_timeout($socket, 15);

        try {
            $this->leerRespuesta($socket, [220]);
            $ehloHost = preg_replace('/[^A-Za-z0-9.\-]/', '', (string)($_SERVER['SERVER_NAME'] ?? 'localhost')) ?: 'localhost';
            $this->enviarComando($socket, "EHLO {$ehloHost}", [250]);

            if ($encryption === 'tls') {
                $this->enviarComando($socket, 'STARTTLS', [220]);
                $crypto = @stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                if ($crypto !== true) {
                    throw new RuntimeException('No fue posible iniciar el cifrado STARTTLS con el servidor SMTP.');
                }
                $this->enviarComando($socket, "EHLO {$ehloHost}", [250]);
            }

            if ($user !== '') {
                $this->enviarComando($socket, 'AUTH LOGIN', [334]);
                $this->enviarComando($socket, base64_encode($user), [334]);
                $this->enviarComando($socket, base64_encode($pass), [235]);
            }

            $this->enviarComando($socket, "MAIL FROM:<{$fromEmail}>", [250]);
            $this->enviarComando($socket, "RCPT TO:<{$destinatario}>", [250, 251]);
            $this->enviarComando($socket, 'DATA', [354]);

            $asunto = '=?UTF-8?B?' . base64_encode('Código de recuperación - BARBER X') . '?=';
            $fromNameHeader = '=?UTF-8?B?' . base64_encode($fromName) . '?=';
            $boundary = 'bx_' . bin2hex(random_bytes(12));

            $textoPlano = "Hola,\r\n\r\n"
                . "Recibimos una solicitud para restablecer tu contraseña en BARBER X.\r\n"
                . "Tu código de verificación es: {$codigo}\r\n\r\n"
                . "Este código vence en 10 minutos y solo puede usarse una vez.\r\n"
                . "Si no solicitaste este cambio, puedes ignorar este correo.\r\n\r\n"
                . "— Equipo BARBER X";

            $html = "<!DOCTYPE html><html lang='es'><body style='margin:0;padding:24px;background:#11110f;color:#f4f2ec;font-family:Arial,sans-serif;'>"
                . "<div style='max-width:460px;margin:0 auto;padding:28px;border:1px solid #30302b;border-radius:14px;background:#191917;'>"
                . "<p style='margin:0 0 8px;color:#ffe01b;font-size:12px;font-weight:700;letter-spacing:2px;text-transform:uppercase;'>BARBER X</p>"
                . "<h1 style='margin:0 0 12px;font-size:22px;color:#f4f2ec;'>Recuperación de contraseña</h1>"
                . "<p style='margin:0 0 18px;font-size:14px;line-height:1.6;color:#c9c7be;'>Usa el siguiente código de verificación para crear una nueva contraseña. Es válido durante <strong>10 minutos</strong> y solo se puede usar una vez.</p>"
                . "<div style='padding:16px;border:1px solid #ffe01b;border-radius:10px;background:#11110f;text-align:center;font-size:32px;font-weight:700;letter-spacing:8px;color:#fff275;'>{$codigo}</div>"
                . "<p style='margin:18px 0 0;font-size:12px;line-height:1.5;color:#92918a;'>Si no solicitaste este cambio, ignora este mensaje. Tu contraseña actual seguirá funcionando.</p>"
                . "</div></body></html>";

            $mensaje = implode("\r\n", [
                "From: {$fromNameHeader} <{$fromEmail}>",
                "To: <{$destinatario}>",
                "Subject: {$asunto}",
                'Date: ' . date('r'),
                'MIME-Version: 1.0',
                "Content-Type: multipart/alternative; boundary=\"{$boundary}\"",
                '',
                "--{$boundary}",
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($textoPlano)),
                "--{$boundary}",
                'Content-Type: text/html; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
                '',
                chunk_split(base64_encode($html)),
                "--{$boundary}--",
                '.',
            ]) . "\r\n";

            if (fwrite($socket, $mensaje) === false) {
                throw new RuntimeException('No se pudo transmitir el cuerpo del correo SMTP.');
            }
            $this->leerRespuesta($socket, [250]);
            @fwrite($socket, "QUIT\r\n");
        } finally {
            fclose($socket);
        }
    }

    /**
     * @param resource $socket
     * @param list<int> $codigosEsperados
     */
    private function enviarComando($socket, string $comando, array $codigosEsperados): void
    {
        if (fwrite($socket, $comando . "\r\n") === false) {
            throw new RuntimeException('Error escribiendo comando SMTP.');
        }
        $this->leerRespuesta($socket, $codigosEsperados);
    }

    /**
     * @param resource $socket
     * @param list<int> $codigosEsperados
     */
    private function leerRespuesta($socket, array $codigosEsperados): void
    {
        $respuesta = '';
        while (($linea = fgets($socket, 515)) !== false) {
            $respuesta .= $linea;
            if (isset($linea[3]) && $linea[3] === ' ') {
                break;
            }
        }
        $codigo = (int)substr($respuesta, 0, 3);
        if (!in_array($codigo, $codigosEsperados, true)) {
            throw new RuntimeException("Respuesta SMTP inesperada ({$codigo}): " . trim($respuesta));
        }
    }
}
