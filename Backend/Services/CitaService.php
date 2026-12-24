<?php
// Gestiona horarios y reservas. POO: encapsulamiento del repositorio privado (linea 16) y abstraccion por interfaz (constructor linea 19).

declare(strict_types=1);

require_once __DIR__ . '/CalidadLogger.php';
require_once __DIR__ . '/../Repositories/CitaRepositoryInterface.php';

/**
 * Servicio de negocio para consulta, agendamiento, reprogramación y cancelación de citas.
 */
final class CitaService
{
    private const ROLES_PERMITIDOS = ['admin', 'cliente', 'barbero'];

    private CitaRepositoryInterface $repository;

    // Método __construct: Inicializa la instancia y sus dependencias.
    public function __construct(CitaRepositoryInterface $repository)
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
        if (!is_array($usuarioSesion) || !in_array($usuarioSesion['rol'] ?? '', self::ROLES_PERMITIDOS, true)) {
            $this->responder(401, ['error' => 'Inicia sesión para gestionar las citas.']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        try {
            if ($usuarioSesion['rol'] === 'barbero' && !$this->repository->esBarberoAutorizado((int)$usuarioSesion['id'])) {
                $this->responder(401, ['error' => 'La cuenta de barbero no está autorizada. Contacta al administrador.']);
            }

            if ($metodo === 'GET' && ($queryParams['accion'] ?? '') === 'horarios') {
                $this->manejarHorarios($usuarioSesion, $queryParams);
            }

            if ($metodo === 'GET') {
                $this->repository->completarCitasVencidas();
                $this->manejarListado($usuarioSesion);
            }

            if ($metodo === 'POST') {
                $this->manejarCreacion($usuarioSesion, $body);
            }

            if ($metodo === 'PUT') {
                $this->manejarActualizacion($usuarioSesion, $queryParams, $body);
            }

            $this->responder(405, ['error' => 'Método no permitido.'], ['Allow' => 'GET, POST, PUT']);
        } catch (PDOException $error) {
            if ($this->repository->inTransaction()) {
                $this->repository->rollBack();
            }
            $conexion = method_exists($this->repository, 'getConexion') ? $this->repository->getConexion() : null;
            CalidadLogger::registrarError($conexion, 'Gestión de citas', 'Error en la API de citas de BARBER x: ' . $error->getMessage());
            $this->responder(500, ['error' => 'No fue posible completar la operación de citas. Verifica la base de datos.']);
        }
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     * @param array<string, mixed> $queryParams
     */
    private function manejarHorarios(array $usuarioSesion, array $queryParams): void
    {
        $idBarbero = filter_var($queryParams['id_barbero'] ?? null, FILTER_VALIDATE_INT);
        $fechaTexto = trim((string)($queryParams['fecha'] ?? ''));
        $fecha = DateTime::createFromFormat('!Y-m-d', $fechaTexto);
        $erroresFecha = DateTime::getLastErrors();

        if (!$idBarbero || $idBarbero < 1 || !$fecha || $fecha->format('Y-m-d') !== $fechaTexto || ($erroresFecha && ($erroresFecha['warning_count'] || $erroresFecha['error_count']))) {
            $this->responder(422, ['error' => 'Selecciona un barbero y una fecha válidos.']);
        }
        if ($usuarioSesion['rol'] === 'barbero' && $idBarbero !== (int)$usuarioSesion['id']) {
            $this->responder(403, ['error' => 'Solo puedes consultar tus propios horarios.']);
        }
        if (!$this->repository->barberoActivo((int)$idBarbero)) {
            $this->responder(422, ['error' => 'El barbero seleccionado no está disponible.']);
        }

        $idCitaExcluir = null;
        if (isset($queryParams['id_cita'])) {
            $idCitaExcluir = filter_var($queryParams['id_cita'], FILTER_VALIDATE_INT);
            if (!$idCitaExcluir || $idCitaExcluir < 1 || $usuarioSesion['rol'] !== 'cliente') {
                $this->responder(422, ['error' => 'La cita que intentas reprogramar no es válida.']);
            }
            if (!$this->repository->citaPropiaReprogramable((int)$idCitaExcluir, (int)$usuarioSesion['id'])) {
                $this->responder(404, ['error' => 'La cita no está disponible para reprogramar.']);
            }
        }

        $fechaFin = (clone $fecha)->modify('+1 day');
        $horasOcupadas = $this->repository->obtenerHorasOcupadas(
            (int)$idBarbero,
            $fecha->format('Y-m-d 00:00:00'),
            $fechaFin->format('Y-m-d 00:00:00'),
            $idCitaExcluir !== null ? (int)$idCitaExcluir : null
        );

        $minutosOcupados = [];
        foreach ($horasOcupadas as $horaOcupada) {
            $partesHora = explode(':', $horaOcupada);
            $minutosOcupados[] = ((int)$partesHora[0] * 60) + (int)$partesHora[1];
        }

        $ahora = new DateTime();
        $horarios = [];
        for ($minuto = 7 * 60; $minuto <= 20 * 60; $minuto += 60) {
            $hora = sprintf('%02d:%02d', intdiv($minuto, 60), $minuto % 60);
            $horario = DateTime::createFromFormat('!Y-m-d H:i', "$fechaTexto $hora");
            $agendada = false;
            foreach ($minutosOcupados as $minutoOcupado) {
                if ($minuto < $minutoOcupado + 60 && $minuto + 60 > $minutoOcupado) {
                    $agendada = true;
                    break;
                }
            }
            $pasada = $horario <= $ahora;
            $horarios[] = [
                'hora' => $hora,
                'disponible' => !$agendada && !$pasada,
                'estado' => $agendada || $pasada ? 'No disponible' : 'Disponible',
            ];
        }

        $this->responder(200, $horarios);
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     */
    private function manejarListado(array $usuarioSesion): void
    {
        $citas = $this->repository->listarPorRol((string)$usuarioSesion['rol'], (int)$usuarioSesion['id']);
        if ($usuarioSesion['rol'] === 'barbero') {
            foreach ($citas as &$cita) {
                unset($cita['cliente_email'], $cita['cliente_telefono'], $cita['notas']);
            }
            unset($cita);
        }
        $this->responder(200, $citas);
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     * @param array<string, mixed>|null $body
     */
    private function manejarCreacion(array $usuarioSesion, ?array $body): void
    {
        if ($usuarioSesion['rol'] !== 'cliente') {
            $this->responder(403, ['error' => 'Solo los clientes pueden agendar citas.']);
        }
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }

        $idServicio = filter_var($body['id_servicio'] ?? null, FILTER_VALIDATE_INT);
        $idBarbero = filter_var($body['id_barbero'] ?? null, FILTER_VALIDATE_INT);
        $fechaTexto = trim((string)($body['fecha_hora'] ?? ''));
        $notas = trim((string)($body['notas'] ?? ''));
        $fecha = DateTime::createFromFormat('!Y-m-d\TH:i', $fechaTexto);
        $erroresFecha = DateTime::getLastErrors();

        if (!$idServicio || $idServicio < 1 || !$idBarbero || $idBarbero < 1 || !$fecha || ($erroresFecha && ($erroresFecha['warning_count'] || $erroresFecha['error_count']))) {
            $this->responder(422, ['error' => 'Selecciona un servicio, un barbero y una fecha y hora válidas.']);
        }

        $minutoDelDia = ((int)$fecha->format('H')) * 60 + (int)$fecha->format('i');
        if ($minutoDelDia < 7 * 60 || $minutoDelDia > 20 * 60 || ($minutoDelDia - 7 * 60) % 60 !== 0) {
            $this->responder(422, ['error' => 'Selecciona un horario entre las 7:00 AM y las 8:00 PM, en intervalos de 60 minutos.']);
        }
        if ($fecha <= new DateTime()) {
            $this->responder(422, ['error' => 'La cita debe programarse para una fecha futura.']);
        }
        if (function_exists('mb_strlen') ? mb_strlen($notas, 'UTF-8') > 500 : strlen($notas) > 500) {
            $this->responder(422, ['error' => 'Las notas no pueden superar 500 caracteres.']);
        }

        $precioServicio = $this->repository->obtenerPrecioServicioActivo((int)$idServicio);
        if ($precioServicio === null) {
            $this->responder(422, ['error' => 'El servicio seleccionado no está disponible.']);
        }
        if (!$this->repository->barberoActivo((int)$idBarbero)) {
            $this->responder(422, ['error' => 'El barbero seleccionado no está disponible.']);
        }

        $this->repository->beginTransaction();
        if (!$this->repository->bloquearBarberoActivo((int)$idBarbero)) {
            $this->repository->rollBack();
            $this->responder(422, ['error' => 'El barbero seleccionado ya no está disponible.']);
        }

        $fechaFin = (clone $fecha)->modify('+60 minutes');
        if ($this->repository->existeTraslape((int)$idBarbero, $fecha->format('Y-m-d H:i:s'), $fechaFin->format('Y-m-d H:i:s'))) {
            $this->repository->rollBack();
            $this->responder(409, ['error' => 'Ese horario ya está agendado. Selecciona otra hora disponible.']);
        }

        $idCita = $this->repository->crearCita(
            (int)$usuarioSesion['id'],
            (int)$idBarbero,
            $fecha->format('Y-m-d H:i:s'),
            $precioServicio,
            $notas === '' ? null : $notas
        );
        $this->repository->asociarServicio($idCita, (int)$idServicio, $precioServicio);
        $this->repository->commit();

        $this->responder(201, ['id' => $idCita, 'mensaje' => 'Tu cita fue agendada y registrada.']);
    }

    /**
     * @param array<string, mixed> $usuarioSesion
     * @param array<string, mixed> $queryParams
     * @param array<string, mixed>|null $body
     */
    private function manejarActualizacion(array $usuarioSesion, array $queryParams, ?array $body): void
    {
        $id = filter_var($queryParams['id'] ?? null, FILTER_VALIDATE_INT);
        if (!is_array($body)) {
            $this->responder(400, ['error' => 'Los datos enviados no son válidos.']);
        }
        if (!$id || $id < 1) {
            $this->responder(422, ['error' => 'La cita o el estado seleccionado no son válidos.']);
        }

        $idCita = (int)$id;

        if ($usuarioSesion['rol'] === 'cliente') {
            $this->manejarActualizacionCliente($idCita, (int)$usuarioSesion['id'], $body);
        }

        if ($usuarioSesion['rol'] !== 'admin') {
            $this->responder(403, ['error' => 'No tienes permiso para actualizar esta cita.']);
        }

        $estado = (string)($body['estado'] ?? '');
        if (!in_array($estado, ['pendiente', 'completada', 'cancelada'], true)) {
            $this->responder(422, ['error' => 'La cita o el estado seleccionado no son válidos.']);
        }

        $actualizado = $this->repository->actualizarEstadoAdmin($idCita, ucfirst($estado));
        if (!$actualizado && !$this->repository->existeCita($idCita)) {
            $this->responder(404, ['error' => 'No se encontró la cita solicitada.']);
        }

        $this->responder(200, ['mensaje' => 'Estado de la cita actualizado.']);
    }

    /**
     * @param array<string, mixed> $body
     */
    private function manejarActualizacionCliente(int $idCita, int $idCliente, array $body): void
    {
        $accion = (string)($body['accion'] ?? '');
        if (!in_array($accion, ['cancelar', 'reprogramar'], true)) {
            $this->responder(422, ['error' => 'La acción solicitada para la cita no es válida.']);
        }

        if ($accion === 'cancelar') {
            $this->repository->beginTransaction();
            $filaCita = $this->repository->obtenerCitaPropiaParaActualizar($idCita, $idCliente);
            if (!$filaCita) {
                $this->repository->rollBack();
                $this->responder(404, ['error' => 'No se encontró una cita activa de tu cuenta con ese número.']);
            }
            if (!in_array($filaCita['estado'], ['pendiente', 'confirmada'], true) || new DateTime($filaCita['fecha_hora']) <= new DateTime()) {
                $this->repository->rollBack();
                $this->responder(422, ['error' => 'Solo puedes cancelar citas futuras que aún estén pendientes.']);
            }
            $hoy = new DateTimeImmutable('today');
            $diaCita = (new DateTimeImmutable($filaCita['fecha_hora']))->setTime(0, 0, 0);
            $limiteCancelacion = $diaCita->modify('-1 day');
            if ($hoy > $limiteCancelacion) {
                $this->repository->rollBack();
                $this->responder(422, ['error' => 'Solo puedes cancelar una cita hasta un día antes de la fecha programada.']);
            }
            $this->repository->cancelarCitaPropia($idCita, $idCliente);
            $this->repository->commit();
            $this->responder(200, ['mensaje' => 'La cita fue cancelada.']);
        }

        $idBarbero = filter_var($body['id_barbero'] ?? null, FILTER_VALIDATE_INT);
        $fechaTexto = trim((string)($body['fecha_hora'] ?? ''));
        $fecha = DateTime::createFromFormat('!Y-m-d\TH:i', $fechaTexto);
        $erroresFecha = DateTime::getLastErrors();

        if (!$idBarbero || $idBarbero < 1 || !$fecha || ($erroresFecha && ($erroresFecha['warning_count'] || $erroresFecha['error_count']))) {
            $this->responder(422, ['error' => 'Selecciona un barbero y una fecha y hora válidas para reprogramar.']);
        }

        $minutoDelDia = ((int)$fecha->format('H')) * 60 + (int)$fecha->format('i');
        if ($minutoDelDia < 7 * 60 || $minutoDelDia > 20 * 60 || ($minutoDelDia - 7 * 60) % 60 !== 0 || $fecha <= new DateTime()) {
            $this->responder(422, ['error' => 'Selecciona una hora futura entre las 7:00 AM y las 8:00 PM, en intervalos de 60 minutos.']);
        }

        $this->repository->beginTransaction();
        if (!$this->repository->bloquearBarberoActivo((int)$idBarbero)) {
            $this->repository->rollBack();
            $this->responder(422, ['error' => 'El barbero seleccionado ya no está disponible.']);
        }

        $filaCita = $this->repository->obtenerCitaPropiaParaActualizar($idCita, $idCliente);
        if (!$filaCita) {
            $this->repository->rollBack();
            $this->responder(404, ['error' => 'No se encontró una cita activa de tu cuenta con ese número.']);
        }
        if (!in_array($filaCita['estado'], ['pendiente', 'confirmada'], true) || new DateTime($filaCita['fecha_hora']) <= new DateTime()) {
            $this->repository->rollBack();
            $this->responder(422, ['error' => 'Solo puedes reprogramar citas futuras que aún estén pendientes.']);
        }

        $fechaFin = (clone $fecha)->modify('+60 minutes');
        if ($this->repository->existeTraslape((int)$idBarbero, $fecha->format('Y-m-d H:i:s'), $fechaFin->format('Y-m-d H:i:s'), $idCita)) {
            $this->repository->rollBack();
            $this->responder(409, ['error' => 'Ese horario ya está agendado. Selecciona otra hora disponible.']);
        }

        $this->repository->reprogramarCitaPropia($idCita, $idCliente, (int)$idBarbero, $fecha->format('Y-m-d H:i:s'));
        $this->repository->commit();
        $this->responder(200, ['mensaje' => 'La cita fue reprogramada.']);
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
