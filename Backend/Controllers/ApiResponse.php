<?php
// Convierte errores en respuestas HTTP JSON. POO: herencia en ApiResponseException, que extiende RuntimeException (linea 6).
// Capa: controlador PHP que recibe solicitudes HTTP y delega al servicio.

// Clase ApiResponseException utilizada por BARBER X para organizar esta responsabilidad.
final class ApiResponseException extends RuntimeException
{
// Propiedad interna que conserva estado necesario para esta operación.
    public int $statusCode;
    public array|string $body;
    public array $headers;

// Inicializa la clase y prepara sus conexiones o valores internos.
    public function __construct(int $statusCode, array|string $body, array $headers = [])
    {
        parent::__construct("API response");
        $this->statusCode = $statusCode;
        $this->body = $body;
        $this->headers = $headers;
    }
}

// Ejecuta la acción y convierte sus respuestas controladas a JSON.
function sendApiResponse(callable $action): void
{
    require_once __DIR__ . "/../Config/EnvLoader.php";
    date_default_timezone_set(EnvLoader::get("APP_TIMEZONE", "America/Bogota"));
    header("Content-Type: application/json; charset=utf-8");
// Gestiona la sesión autenticada y protege la cuenta dentro de BARBER X.
    session_set_cookie_params([
        "lifetime" => 28800,
        "path" => "/",
        "httponly" => true,
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "samesite" => "Lax",
    ]);
    session_start();

    $metodo = strtoupper((string)($_SERVER["REQUEST_METHOD"] ?? "GET"));
    $scriptActual = basename((string)($_SERVER["SCRIPT_NAME"] ?? ""));

    // Verifica expiración de sesión en el servidor (8 horas desde el inicio de sesión).
    if (isset($_SESSION["usuario"]) && isset($_SESSION["expira_en"]) && time() > (int)$_SESSION["expira_en"]) {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $cookie = session_get_cookie_params();
            setcookie(session_name(), "", [
                "expires" => time() - 3600,
                "path" => $cookie["path"],
                "domain" => $cookie["domain"],
                "secure" => $cookie["secure"],
                "httponly" => $cookie["httponly"],
                "samesite" => $cookie["samesite"],
            ]);
        }
        session_destroy();
        if (!($metodo === "GET" && $scriptActual === "sesion.php")) {
            http_response_code(401);
            echo json_encode(
                ["error" => "Tu sesión ha expirado. Inicia sesión nuevamente."],
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            return;
        }
    }

    if (session_status() === PHP_SESSION_ACTIVE && empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }

    // Valida versión de sesión para cerrar sesiones abiertas tras un cambio de contraseña.
    if (isset($_SESSION["usuario"]) && in_array($_SESSION["usuario"]["rol"] ?? "", ["cliente", "barbero"], true)) {
        try {
            require_once __DIR__ . "/../Repositories/ConexionBaseDatos.php";
            $conexion = new ConexionBaseDatos();
            $rolSesion = (string)$_SESSION["usuario"]["rol"];
            $idSesion = (int)($_SESSION["usuario"]["id"] ?? 0);
            $sqlVersion = $rolSesion === "cliente"
                ? "SELECT session_version FROM cliente WHERE id_clte = :id LIMIT 1"
                : "SELECT session_version FROM cuenta_barbero WHERE id_barbero = :id LIMIT 1";
            $stmtVersion = $conexion->prepare($sqlVersion);
            $stmtVersion->execute(["id" => $idSesion]);
            $rowVersion = $stmtVersion->fetch();
            $versionActual = is_array($rowVersion) ? (int)$rowVersion["session_version"] : null;
            $versionSesion = (int)($_SESSION["usuario"]["session_version"] ?? 1);
            if ($versionActual === null || $versionActual !== $versionSesion) {
                unset($_SESSION["usuario"]);
                if (!($metodo === "GET" && $scriptActual === "sesion.php")) {
                    http_response_code(401);
                    echo json_encode(
                        ["error" => "Tu sesión expiró porque se actualizó la contraseña. Inicia sesión nuevamente."],
                        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                    );
                    return;
                }
            }
        } catch (Throwable) {
            // Ignora si la columna session_version aún no fue migrada en el entorno.
        }
    }

    // Valida token CSRF obligatorio en mutaciones autenticadas.
    if (in_array($metodo, ["POST", "PUT", "DELETE"], true) && isset($_SESSION["usuario"])) {
        $tokenRecibido = (string)($_SERVER["HTTP_X_CSRF_TOKEN"] ?? "");
        $tokenSesion = (string)($_SESSION["csrf_token"] ?? "");
        if ($tokenRecibido === "" || $tokenSesion === "" || !hash_equals($tokenSesion, $tokenRecibido)) {
            http_response_code(403);
            echo json_encode(["error" => "Token CSRF inválido o faltante."], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            return;
        }
    }

// Encapsula operaciones que pueden fallar para controlar la respuesta y el registro de calidad.
    try {
        $action();
    } catch (ApiResponseException $response) {
        http_response_code($response->statusCode);
// Recorre los elementos necesarios y aplica la misma operación a cada uno.
        foreach ($response->headers as $name => $value) {
            header($name . ": " . $value);
        }

        echo is_array($response->body)
            ? json_encode($response->body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
            : $response->body;
    }
}
