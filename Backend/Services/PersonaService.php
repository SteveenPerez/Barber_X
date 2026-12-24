<?php
// Gestiona los datos de clientes y barberos. POO: encapsulamiento del repositorio privado (linea 16) y abstraccion por interfaz (constructor linea 19).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/PersonaRepositoryInterface.php';

/**
 * Servicio de negocio para administrar clientes y barberos.
 */
final class PersonaService
{
    private const TIPOS_VALIDOS = ['clientes', 'barberos'];

    private PersonaRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(PersonaRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    /**
     * @param array<string, mixed>|null $usuarioSesion
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed>|null $body
     */
    public function handle(string $metodo, ?array $usuarioSesion, array $queryParams, ?array $body): void
    {
        if (!is_array($usuarioSesion) || ($usuarioSesion['rol'] ?? '') !== 'admin') {
            $this->responder(403, ['error' => 'Debes iniciar sesión como administrador para administrar estos registros.']);
        }

        try {
            $tipo = (string)($queryParams['tipo'] ?? '');
            if (!in_array($tipo, self::TIPOS_VALIDOS, true)) {
                $this->responder(400, ['error' => 'Selecciona una categoría válida: clientes o barberos.']);
            }

            if ($metodo === 'GET') {
                $filas = $this->repository->listar($tipo);
                $this->responder(200, array_map(
                    fn(array $persona): array => $this->formatoPersona($persona, $tipo),
                    $filas
                ));
            }

            if ($metodo === 'POST') {
                $this->manejarPost($tipo, $body);
            }

            $id = filter_var($queryParams['id'] ?? null, FILTER_VALIDATE_INT);
            if (!$id || $id < 1) {
                $this->responder(400, ['error' => 'El identificador no es válido.']);
            }
            $idEntero = (int)$id;

            if ($metodo === 'PUT') {
                $this->manejarPut($tipo, $idEntero, $body);
            }

            if ($metodo === 'DELETE') {
                if (!$this->repository->eliminar($tipo, $idEntero)) {
                    $this->responder(404, ['error' => 'No se encontró el registro que deseas eliminar.']);
                }
                $this->responder(200, ['mensaje' => 'Registro eliminado correctamente.']);
            }

            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST, PUT, DELETE']);
        } catch (PDOException $error) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            if ($error->getCode() === '23000') {
                if ($metodo === 'DELETE') {
                    $mensaje = $tipo === 'barberos'
                        ? 'No se puede eliminar este barbero porque tiene citas registradas. Márcalo como Inactivo al editarlo.'
                        : 'No se puede eliminar este cliente porque tiene citas registradas en el historial.';
                    $this->responder(409, ['error' => $mensaje]);
                }
                $this->responder(409, ['error' => 'No se pudo guardar el registro porque ya existe información duplicada o relacionada.']);
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Gestión de personas', 'Error de base de datos en la API de personas: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible completar la operación. Verifica las tablas y la conexión con MySQL.']);
        } catch (Throwable $error) {
            if ($error instanceof ApiResponseException) {
                throw $error;
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Error de servidor en personas', 'Error en la API de personas: ' . $error->getMessage());
            $this->responder(500, ['error' => 'Ocurrió un error en el servidor al procesar la solicitud.']);
        }
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function manejarPost(string $tipo, ?array $body): void
    {
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
        }

        $persona = $this->validarPersona($body, $tipo);
        $contrasenaBarbero = $tipo === 'barberos' ? (string)($body['contrasena'] ?? '') : '';
        if ($tipo === 'barberos') {
            $this->validarContrasenaBarbero($contrasenaBarbero, true);
        }

        if ($this->repository->existeEmailEnCategoria($tipo, $persona['email'])) {
            $this->responder(409, ['error' => 'Ya existe un registro con ese correo en esta categoría.']);
        }
        if ($this->repository->existeEmailEnOtraCategoria($tipo, $persona['email'])) {
            $this->responder(409, ['error' => 'Ese correo ya está registrado en la otra categoría de cuentas.']);
        }

        if ($tipo === 'barberos') {
            $this->repository->beginTransaction();
        }

        $hash = $tipo === 'barberos' ? password_hash($contrasenaBarbero, PASSWORD_DEFAULT) : '';
        $persona['id'] = $this->repository->crear($tipo, $persona, $hash);

        if ($tipo === 'barberos') {
            $persona['tiene_cuenta'] = true;
            $this->repository->commit();
        }

        $this->responder(201, $this->formatoPersona($persona, $tipo));
    }

    /**
     * @param array<string, mixed>|null $body
     */
    private function manejarPut(string $tipo, int $id, ?array $body): void
    {
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'La solicitud no contiene datos JSON válidos.']);
        }

        $persona = $this->validarPersona($body, $tipo);
        $contrasenaBarbero = $tipo === 'barberos' ? (string)($body['contrasena'] ?? '') : '';
        if ($tipo === 'barberos') {
            $this->validarContrasenaBarbero($contrasenaBarbero, false);
            $requerida = !$this->repository->tieneCuentaBarberoAutorizada($id);
            $this->validarContrasenaBarbero($contrasenaBarbero, $requerida);
        }

        if ($this->repository->existeEmailEnCategoria($tipo, $persona['email'], $id)) {
            $this->responder(409, ['error' => 'Ya existe otro registro con ese correo en esta categoría.']);
        }
        if ($this->repository->existeEmailEnOtraCategoria($tipo, $persona['email'])) {
            $this->responder(409, ['error' => 'Ese correo ya está registrado en la otra categoría de cuentas.']);
        }

        if ($tipo === 'barberos') {
            $this->repository->beginTransaction();
        }

        $hash = ($tipo === 'barberos' && $contrasenaBarbero !== '') ? password_hash($contrasenaBarbero, PASSWORD_DEFAULT) : '';
        $actualizado = $this->repository->actualizar($tipo, $id, $persona, $hash);

        if (!$actualizado && !$this->repository->existePorId($tipo, $id)) {
            if ($tipo === 'barberos') {
                $this->repository->rollBack();
            }
            $this->responder(404, ['error' => 'No se encontró el registro que deseas editar.']);
        }

        if ($tipo === 'barberos') {
            $persona['tiene_cuenta'] = true;
            $this->repository->commit();
        }

        $persona['id'] = $id;
        $this->responder(200, $this->formatoPersona($persona, $tipo));
    }

    /**
     * @param array<string, mixed> $entrada
     * @return array<string, mixed>
     */
    public function validarPersona(array $entrada, string $tipo): array
    {
        $persona = [
            'nombre' => trim((string)($entrada['nombre'] ?? '')),
            'apellido' => trim((string)($entrada['apellido'] ?? '')),
            'telefono' => trim((string)($entrada['telefono'] ?? '')),
            'email' => trim((string)($entrada['email'] ?? '')),
            'especialidad' => trim((string)($entrada['especialidad'] ?? '')),
            'activo' => (string)($entrada['activo'] ?? '1'),
        ];

        if ($persona['nombre'] === '' || $persona['apellido'] === '' || $persona['telefono'] === '' || $persona['email'] === '') {
            $this->responder(422, ['error' => 'Completa nombre, apellido, teléfono y correo electrónico.']);
        }
        if (!filter_var($persona['email'], FILTER_VALIDATE_EMAIL)) {
            $this->responder(422, ['error' => 'Escribe un correo electrónico válido.']);
        }

        $limites = ['nombre' => 50, 'apellido' => 50, 'telefono' => 20, 'email' => 100];
        foreach ($limites as $campo => $limite) {
            if ($this->longitud($persona[$campo]) > $limite) {
                $this->responder(422, ['error' => "El campo {$campo} supera el máximo de {$limite} caracteres."]);
            }
        }

        if ($tipo === 'barberos' && ($persona['especialidad'] === '' || $this->longitud($persona['especialidad']) > 100)) {
            $this->responder(422, ['error' => 'Indica una especialidad de hasta 100 caracteres para el barbero.']);
        }
        if (!in_array($persona['activo'], ['0', '1'], true)) {
            $this->responder(422, ['error' => 'El estado seleccionado no es válido.']);
        }

        return $persona;
    }

    // Método validarContrasenaBarbero: Valida y normaliza los datos recibidos antes de procesarlos.
    private function validarContrasenaBarbero(string $contrasena, bool $requerida): void
    {
        if ($requerida && $contrasena === '') {
            $this->responder(422, ['error' => 'Define una contraseña para la cuenta del barbero.']);
        }
        if ($contrasena !== '' && strlen($contrasena) < 8) {
            $this->responder(422, ['error' => 'La contraseña del barbero debe tener al menos 8 caracteres.']);
        }
    }

    /**
     * @param array<string, mixed> $persona
     * @return array<string, mixed>
     */
    private function formatoPersona(array $persona, string $tipo): array
    {
        $resultado = [
            'id' => (int)$persona['id'],
            'nombre' => $persona['nombre'],
            'apellido' => $persona['apellido'],
            'name' => trim($persona['nombre'] . ' ' . $persona['apellido']),
            'email' => $persona['email'],
            'phone' => $persona['telefono'],
            'type' => $tipo,
        ];
        if ($tipo !== 'clientes') {
            $resultado['status'] = (int)$persona['activo'] === 1 ? 'active' : 'inactive';
        }
        if ($tipo === 'barberos') {
            $resultado['especialidad'] = $persona['especialidad'];
            $resultado['tiene_cuenta'] = (bool)($persona['tiene_cuenta'] ?? false);
        }
        return $resultado;
    }

    // Método longitud: Implementa la operación longitud dentro de esta clase.
    private function longitud(string $valor): int
    {
        return function_exists('mb_strlen') ? mb_strlen($valor, 'UTF-8') : strlen($valor);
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
