<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TicketRepository;
use App\Repositories\TecnicoRepository;
use DateInterval;
use DateTimeImmutable;
use PDO;
use RuntimeException;
use Throwable;

final class TicketService
{
    private const PRIORIDADES = ['Alta', 'Media', 'Baja'];
    private const ESTADOS = ['ABIERTO', 'EN CURSO', 'CERRADO'];
    private const SLA_HORAS = ['Alta' => 4, 'Media' => 24, 'Baja' => 72];
    private const MAX_ACTIVOS_POR_TECNICO = 5;

    public function __construct(
        private readonly PDO $pdo,
        private readonly TicketRepository $repository,
        private readonly TecnicoRepository $tecnicoRepository
    ) {
    }

    public function crear(array $input): array
    {
        $data = $this->validarCreacion($input);

        $usuario = $this->repository->findActiveUsuarioByCodigo($data['usuario_codigo']);
        if ($usuario === null) {
            throw new ValidationException(['usuario_codigo' => 'Usuario no encontrado o inactivo.'], 422);
        }
        if ($this->repository->findCategoriaById($data['categoria_id']) === null) {
            throw new ValidationException(['categoria_id' => 'La categoria no existe.'], 422);
        }
        $tecnico = $this->repository->findTecnicoById($data['tecnico_id']);
        if ($tecnico === null || (int) $tecnico['activo'] !== 1) {
            throw new ValidationException(['tecnico_id' => 'Tecnico no encontrado o inactivo.'], 422);
        }

        $now = new DateTimeImmutable('now');
        $fechaLimite = $this->calcularFechaLimite($data['prioridad'], $now);
        $anio = (int) $now->format('Y');

        try {
            $this->pdo->beginTransaction();

            $tecnicoLock = $this->repository->findTecnicoByIdForUpdate($data['tecnico_id']);
            if ($tecnicoLock === null || (int) $tecnicoLock['activo'] !== 1) {
                $this->pdo->rollBack();
                throw new ValidationException(['tecnico_id' => 'Tecnico no encontrado o inactivo.'], 422);
            }

            $activos = $this->tecnicoRepository->countActiveTicketsForUpdate($data['tecnico_id']);
            if ($activos >= self::MAX_ACTIVOS_POR_TECNICO) {
                $this->pdo->rollBack();
                throw new ValidationException(['tecnico_id' => 'El tecnico ya tiene 5 tickets activos (maximo 5).'], 422, 'VALIDATION_ERROR', 'Datos de entrada invalidos.');
            }

            $numero = $this->repository->nextNumero($anio);
            $ticketId = $this->repository->createTicket([
                'numero' => $numero,
                'usuario_id' => (int) $usuario['id'],
                'categoria_id' => $data['categoria_id'],
                'tecnico_id' => $data['tecnico_id'],
                'descripcion' => $data['descripcion'],
                'prioridad' => $data['prioridad'],
                'estado' => 'ABIERTO',
                'fecha_creacion' => $now->format('Y-m-d H:i:s'),
                'fecha_limite' => $fechaLimite->format('Y-m-d H:i:s'),
            ]);

            $this->repository->createHistorial([
                'ticket_id' => $ticketId,
                'tipo_evento' => 'CREACION',
                'estado_anterior' => null,
                'estado_nuevo' => 'ABIERTO',
                'tecnico_anterior' => null,
                'tecnico_nuevo' => $data['tecnico_id'],
                'observacion' => 'Ticket creado.',
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $ticket = $this->repository->findByNumero($numero);
        if ($ticket === null) {
            throw new RuntimeException('No se pudo recuperar el ticket creado.');
        }

        return $this->formatearTicket($ticket);
    }
    public function listar(array $query): array
    {
        $page = $this->parsePositiveInt($query['page'] ?? 1) ?? 1;
        $perPage = $this->parsePositiveInt($query['per_page'] ?? 10) ?? 10;
        $perPage = min($perPage, 50);
        $offset = ($page - 1) * $perPage;

        $filters = [];
        $errors = [];

        if (isset($query['estado']) && $query['estado'] !== '') {
            $estado = trim((string) $query['estado']);
            if (!in_array($estado, self::ESTADOS, true)) {
                $errors['estado'] = 'Estado invalido.';
            } else {
                $filters['estado'] = $estado;
            }
        }

        if (isset($query['prioridad']) && $query['prioridad'] !== '') {
            $prioridad = trim((string) $query['prioridad']);
            if (!in_array($prioridad, self::PRIORIDADES, true)) {
                $errors['prioridad'] = 'Prioridad invalida.';
            } else {
                $filters['prioridad'] = $prioridad;
            }
        }

        $tecnicoRaw = $query['tecnico_id'] ?? ($query['tecnico'] ?? null);
        if ($tecnicoRaw !== null && $tecnicoRaw !== '') {
            $tecnicoId = $this->parsePositiveInt($tecnicoRaw);
            if ($tecnicoId === null) {
                $errors['tecnico_id'] = 'Tecnico invalido.';
            } else {
                $filters['tecnico_id'] = $tecnicoId;
            }
        }

        if (isset($query['q']) && trim((string) $query['q']) !== '') {
            $q = trim((string) $query['q']);
            if (mb_strlen($q) > 100) {
                $errors['q'] = 'Busqueda demasiado larga.';
            } else {
                $filters['q'] = $q;
            }
        }

        if (!empty($errors)) {
            throw new ValidationException($errors, 422);
        }

        $total = $this->repository->countSearch($filters);
        $rows = $this->repository->search($filters, $perPage, $offset);
        $items = [];
        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'numero' => $row['numero'],
                'descripcion' => $row['descripcion'],
                'prioridad' => $row['prioridad'],
                'estado' => $row['estado'],
                'fecha_creacion' => $row['fecha_creacion'],
                'fecha_limite' => $row['fecha_limite'],
                'fecha_cierre' => $row['fecha_cierre'],
                'sla' => $this->calcularIndicadorSla($row['prioridad'], $row['estado'], $row['fecha_creacion'], $row['fecha_limite']),
                'usuario' => [
                    'codigo' => $row['usuario_codigo'],
                    'nombre_completo' => trim($row['usuario_nombres'] . ' ' . $row['usuario_apellidos']),
                ],
                'categoria' => [
                    'nombre' => $row['categoria_nombre'],
                ],
                'tecnico' => [
                    'id' => (int) $row['tecnico_id'],
                    'nombre_completo' => trim($row['tecnico_nombres'] . ' ' . $row['tecnico_apellidos']),
                ],
            ];
        }

        return [
            'data' => $items,
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    public function obtenerDetalle(string $numero): array
    {
        $numero = $this->validarNumero($numero);
        $row = $this->repository->findDetailByNumero($numero);
        if ($row === null) {
            throw new RuntimeException('TICKET_NO_ENCONTRADO');
        }

        $historialRows = $this->repository->findHistorialByTicketId((int) $row['id']);
        $historial = [];
        foreach ($historialRows as $h) {
            $historial[] = [
                'id' => (int) $h['id'],
                'tipo_evento' => $h['tipo_evento'],
                'estado_anterior' => $h['estado_anterior'],
                'estado_nuevo' => $h['estado_nuevo'],
                'tecnico_anterior' => $h['tecnico_anterior'] === null ? null : [
                    'id' => (int) $h['tecnico_anterior'],
                    'nombre_completo' => trim(($h['tecnico_anterior_nombres'] ?? '') . ' ' . ($h['tecnico_anterior_apellidos'] ?? '')),
                ],
                'tecnico_nuevo' => $h['tecnico_nuevo'] === null ? null : [
                    'id' => (int) $h['tecnico_nuevo'],
                    'nombre_completo' => trim(($h['tecnico_nuevo_nombres'] ?? '') . ' ' . ($h['tecnico_nuevo_apellidos'] ?? '')),
                ],
                'observacion' => $h['observacion'],
                'fecha_evento' => $h['fecha_evento'],
            ];
        }

        return [
            'id' => (int) $row['id'],
            'numero' => $row['numero'],
            'descripcion' => $row['descripcion'],
            'prioridad' => $row['prioridad'],
            'estado' => $row['estado'],
            'solucion' => $row['solucion'],
            'fecha_creacion' => $row['fecha_creacion'],
            'fecha_limite' => $row['fecha_limite'],
            'fecha_cierre' => $row['fecha_cierre'],
            'sla' => $this->calcularIndicadorSla($row['prioridad'], $row['estado'], $row['fecha_creacion'], $row['fecha_limite']),
            'usuario' => [
                'id' => (int) $row['usuario_id'],
                'codigo' => $row['usuario_codigo'],
                'nombre_completo' => trim($row['usuario_nombres'] . ' ' . $row['usuario_apellidos']),
                'cargo' => $row['usuario_cargo'],
                'area' => $row['usuario_area'],
            ],
            'categoria' => [
                'id' => (int) $row['categoria_id'],
                'nombre' => $row['categoria_nombre'],
            ],
            'tecnico' => [
                'id' => (int) $row['tecnico_id'],
                'codigo' => $row['tecnico_codigo'],
                'nombre_completo' => trim($row['tecnico_nombres'] . ' ' . $row['tecnico_apellidos']),
                'especialidad' => $row['tecnico_especialidad'],
            ],
            'historial' => $historial,
        ];
    }

    public function cambiarEstado(string $numero, array $input): array
    {
        $numero = $this->validarNumero($numero);
        $estadoNuevo = isset($input['estado']) ? trim((string) $input['estado']) : '';
        $solucion = array_key_exists('solucion', $input) ? trim((string) $input['solucion']) : null;
        $observacion = array_key_exists('observacion', $input) ? trim((string) $input['observacion']) : null;

        $errors = [];
        if (!in_array($estadoNuevo, self::ESTADOS, true)) {
            $errors['estado'] = 'Estado invalido.';
        }
        if ($estadoNuevo === 'CERRADO' && ($observacion === null || $observacion === '') && ($solucion === null || $solucion === '')) {
            $errors['observacion'] = 'La observacion/solucion es obligatoria al cerrar el ticket.';
        }
        if ($solucion !== null && mb_strlen($solucion) > 5000) {
            $errors['solucion'] = 'La solucion es demasiado larga.';
        }
        if ($observacion !== null && mb_strlen($observacion) > 1000) {
            $errors['observacion'] = 'La observacion es demasiado larga.';
        }
        if (!empty($errors)) {
            throw new ValidationException($errors, 422);
        }

        try {
            $this->pdo->beginTransaction();
            $ticket = $this->repository->findByNumeroForUpdate($numero);
            if ($ticket === null) {
                $this->pdo->rollBack();
                throw new RuntimeException('TICKET_NO_ENCONTRADO');
            }

            $estadoAnterior = $ticket['estado'];
            $this->assertTransicionValida($estadoAnterior, $estadoNuevo);

            $fechaCierre = $estadoNuevo === 'CERRADO' ? (new DateTimeImmutable('now'))->format('Y-m-d H:i:s') : null;
            $solucionFinal = $estadoNuevo === 'CERRADO' ? ($solucion !== '' ? $solucion : $observacion) : null;
            $obsFinal = $observacion !== '' ? $observacion : ($estadoNuevo === 'CERRADO' ? $solucionFinal : 'Cambio de estado.');

            $this->repository->updateEstado((int) $ticket['id'], $estadoNuevo, $solucionFinal, $fechaCierre);
            $this->repository->createHistorial([
                'ticket_id' => (int) $ticket['id'],
                'tipo_evento' => 'CAMBIO_ESTADO',
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $estadoNuevo,
                'tecnico_anterior' => null,
                'tecnico_nuevo' => null,
                'observacion' => $obsFinal,
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerDetalle($numero);
    }

    public function reasignarTecnico(string $numero, array $input): array
    {
        $numero = $this->validarNumero($numero);
        $tecnicoId = $this->parsePositiveInt($input['tecnico_id'] ?? null);
        $observacion = isset($input['observacion']) ? trim((string) $input['observacion']) : null;

        $errors = [];
        if ($tecnicoId === null) {
            $errors['tecnico_id'] = 'Tecnico invalido.';
        }
        if ($observacion !== null && mb_strlen($observacion) > 1000) {
            $errors['observacion'] = 'La observacion es demasiado larga.';
        }
        if (!empty($errors)) {
            throw new ValidationException($errors, 422);
        }

        try {
            $this->pdo->beginTransaction();
            $ticket = $this->repository->findByNumeroForUpdate($numero);
            if ($ticket === null) {
                $this->pdo->rollBack();
                throw new RuntimeException('TICKET_NO_ENCONTRADO');
            }
            if ($ticket['estado'] === 'CERRADO') {
                $this->pdo->rollBack();
                throw new ValidationException(['estado' => 'No se puede reasignar un ticket cerrado.'], 409, 'TICKET_CERRADO', 'No se puede reasignar un ticket cerrado.');
            }

            $tecnicoAnterior = (int) $ticket['tecnico_id'];
            if ($tecnicoAnterior === $tecnicoId) {
                $this->pdo->rollBack();
                throw new ValidationException(['tecnico_id' => 'El ticket ya esta asignado a ese tecnico.'], 422);
            }

            $tecnicoLock = $this->repository->findTecnicoByIdForUpdate($tecnicoId);
            if ($tecnicoLock === null || (int) $tecnicoLock['activo'] !== 1) {
                $this->pdo->rollBack();
                throw new ValidationException(['tecnico_id' => 'Tecnico no encontrado o inactivo.'], 422);
            }

            $activos = $this->tecnicoRepository->countActiveTicketsForUpdate($tecnicoId);
            if ($activos >= self::MAX_ACTIVOS_POR_TECNICO) {
                $this->pdo->rollBack();
                throw new ValidationException(['tecnico_id' => 'El tecnico ya tiene 5 tickets activos.'], 409, 'TECNICO_SOBRECARGADO', 'No se puede reasignar: tecnico al tope de carga.');
            }

            $this->repository->updateTecnico((int) $ticket['id'], $tecnicoId);
            $this->repository->createHistorial([
                'ticket_id' => (int) $ticket['id'],
                'tipo_evento' => 'REASIGNACION',
                'estado_anterior' => null,
                'estado_nuevo' => null,
                'tecnico_anterior' => $tecnicoAnterior,
                'tecnico_nuevo' => $tecnicoId,
                'observacion' => $observacion !== '' ? $observacion : 'Ticket reasignado.',
            ]);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        return $this->obtenerDetalle($numero);
    }

    private function assertTransicionValida(string $actual, string $nuevo): void
    {
        $permitidas = [
            'ABIERTO' => ['EN CURSO'],
            'EN CURSO' => ['CERRADO'],
            'CERRADO' => [],
        ];

        if ($actual === $nuevo) {
            throw new ValidationException(['estado' => 'El ticket ya se encuentra en ese estado.'], 409, 'TRANSICION_INVALIDA', 'Transicion de estado no permitida.');
        }

        if (!in_array($nuevo, $permitidas[$actual] ?? [], true)) {
            throw new ValidationException(['estado' => "No se permite cambiar de {$actual} a {$nuevo}."], 409, 'TRANSICION_INVALIDA', 'Transicion de estado no permitida.');
        }
    }

    private function calcularIndicadorSla(string $prioridad, string $estado, string $fechaCreacion, string $fechaLimite): ?string
    {
        if ($estado === 'CERRADO') {
            return null;
        }

        $now = new DateTimeImmutable('now');
        $limite = new DateTimeImmutable($fechaLimite);
        if ($now > $limite) {
            return 'Vencido';
        }

        $creacion = new DateTimeImmutable($fechaCreacion);
        $totalSeg = max(1, $limite->getTimestamp() - $creacion->getTimestamp());
        $restanteSeg = $limite->getTimestamp() - $now->getTimestamp();
        $porcentajeRestante = $restanteSeg / $totalSeg;

        return $porcentajeRestante < 0.25 ? 'Por vencer' : 'A tiempo';
    }

    private function validarNumero(string $numero): string
    {
        $numero = trim($numero);
        if (!preg_match('/^TK-\d{4}-\d{6}$/', $numero)) {
            throw new ValidationException(['numero' => 'Numero de ticket invalido.'], 422);
        }
        return $numero;
    }

    private function validarCreacion(array $input): array
    {
        $errors = [];

        $usuarioCodigo = isset($input['usuario_codigo']) ? trim((string) $input['usuario_codigo']) : '';
        if ($usuarioCodigo === '' || strlen($usuarioCodigo) > 20 || !preg_match('/^[A-Za-z0-9_-]+$/', $usuarioCodigo)) {
            $errors['usuario_codigo'] = 'Codigo de usuario invalido.';
        }

        $categoriaId = $this->parsePositiveInt($input['categoria_id'] ?? null);
        if ($categoriaId === null) {
            $errors['categoria_id'] = 'Categoria invalida.';
        }

        $tecnicoId = $this->parsePositiveInt($input['tecnico_id'] ?? null);
        if ($tecnicoId === null) {
            $errors['tecnico_id'] = 'Tecnico invalido.';
        }

        $descripcion = isset($input['descripcion']) ? trim((string) $input['descripcion']) : '';
        $lenDesc = mb_strlen($descripcion);
        if ($descripcion === '' || $lenDesc < 20 || $lenDesc > 1000) {
            $errors['descripcion'] = 'La descripcion es obligatoria (20 a 1000 caracteres).';
        }

        $prioridad = isset($input['prioridad']) ? trim((string) $input['prioridad']) : '';
        if (!in_array($prioridad, self::PRIORIDADES, true)) {
            $errors['prioridad'] = 'Prioridad invalida (Alta, Media, Baja).';
        }

        if (!empty($errors)) {
            throw new ValidationException($errors, 422);
        }

        return [
            'usuario_codigo' => $usuarioCodigo,
            'categoria_id' => $categoriaId,
            'tecnico_id' => $tecnicoId,
            'descripcion' => $descripcion,
            'prioridad' => $prioridad,
        ];
    }

    private function parsePositiveInt(mixed $value): ?int
    {
        if (is_int($value) && $value > 0) {
            return $value;
        }
        if (is_string($value) && ctype_digit($value) && (int) $value > 0) {
            return (int) $value;
        }
        return null;
    }

    private function calcularFechaLimite(string $prioridad, DateTimeImmutable $desde): DateTimeImmutable
    {
        $horas = self::SLA_HORAS[$prioridad] ?? null;
        if ($horas === null) {
            throw new ValidationException(['prioridad' => 'Prioridad invalida.'], 422);
        }
        return match ($prioridad) {
            'Alta' => $desde->add(new DateInterval('PT4H')),
            'Media' => $desde->add(new DateInterval('PT24H')),
            'Baja' => $desde->add(new DateInterval('PT72H')),
            default => $desde->add(new DateInterval('PT' . $horas . 'H')),
        };
    }

    private function formatearTicket(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'numero' => $row['numero'],
            'usuario_id' => (int) $row['usuario_id'],
            'categoria_id' => (int) $row['categoria_id'],
            'tecnico_id' => (int) $row['tecnico_id'],
            'descripcion' => $row['descripcion'],
            'prioridad' => $row['prioridad'],
            'estado' => $row['estado'],
            'solucion' => $row['solucion'],
            'fecha_creacion' => $row['fecha_creacion'],
            'fecha_limite' => $row['fecha_limite'],
            'fecha_cierre' => $row['fecha_cierre'],
        ];
    }
}