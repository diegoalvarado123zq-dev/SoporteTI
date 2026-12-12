<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoriaRepository;
use App\Repositories\TecnicoRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UsuarioRepository;

final class TicketService
{
    public const MAX_TICKETS_TECNICO = 5;
    public const ESTADOS = ['ABIERTO', 'EN CURSO', 'CERRADO'];
    public const PRIORIDADES = ['Alta', 'Media', 'Baja'];

    public function __construct(
        private readonly TicketRepository $tickets,
        private readonly UsuarioRepository $usuarios,
        private readonly TecnicoRepository $tecnicos,
        private readonly CategoriaRepository $categorias,
        private readonly SlaService $sla,
    ) {}

    /**
     * @param array{estado?:string,prioridad?:string,tecnico?:string,q?:string} $filtros
     * @return array{data:list<array<string,mixed>>,meta:array<string,int>}
     */
    public function listar(array $filtros, int $page, int $perPage): array
    {
        $page = max(1, $page);
        $perPage = min(50, max(1, $perPage));
        $resultado = $this->tickets->paginar($filtros, $page, $perPage);

        foreach ($resultado['data'] as &$ticket) {
            $ticket['sla'] = $this->sla->indicador(
                $ticket['estado'],
                $ticket['prioridad'],
                $ticket['fecha_limite'],
            );
        }
        unset($ticket);

        return $resultado;
    }

    /** @return array<string,mixed>|null */
    public function detalle(string $numero): ?array
    {
        $ticket = $this->tickets->findByNumero($numero);
        if ($ticket === null) {
            return null;
        }
        $ticket['sla'] = $this->sla->indicador(
            $ticket['estado'],
            $ticket['prioridad'],
            $ticket['fecha_limite'],
        );
        $ticket['historial'] = $this->tickets->historial((int) $ticket['id']);

        return $ticket;
    }

    /** @param array<string,mixed> $body @return array<string,mixed> */
    public function crear(array $body): array
    {
        $errores = [];

        $codigo = trim((string) ($body['codigo_usuario'] ?? ''));
        $usuario = $codigo === '' ? null : $this->usuarios->findByCodigoActivo($codigo);
        if ($usuario === null) {
            $errores['codigo_usuario'] = 'El codigo de usuario no existe o esta inactivo.';
        }

        $categoriaId = (int) ($body['categoria_id'] ?? 0);
        if (!$this->categorias->existeActiva($categoriaId)) {
            $errores['categoria_id'] = 'Seleccione una categoria valida.';
        }

        $descripcion = trim((string) ($body['descripcion'] ?? ''));
        $longitud = mb_strlen($descripcion);
        if ($longitud < 20 || $longitud > 1000) {
            $errores['descripcion'] = 'La descripcion debe tener entre 20 y 1000 caracteres.';
        }

        $prioridad = (string) ($body['prioridad'] ?? '');
        if (!in_array($prioridad, self::PRIORIDADES, true)) {
            $errores['prioridad'] = 'Prioridad invalida.';
        }

        $tecnicoId = (int) ($body['tecnico_id'] ?? 0);
        $tecnico = $tecnicoId > 0 ? $this->tecnicos->findActivoById($tecnicoId) : null;
        if ($tecnico === null) {
            $errores['tecnico_id'] = 'El tecnico seleccionado no existe o esta inactivo.';
        }
        // La comprobacion del tope se hace dentro de la transaccion, con el
        // tecnico bloqueado (FOR UPDATE): dos peticiones simultaneas no pueden
        // ocupar el mismo cupo. Ver TecnicoRepository::findActivoByIdForUpdate.

        if ($errores !== []) {
            throw new ValidationException('VALIDACION', 'No fue posible registrar el ticket.', $errores, 422);
        }

        $this->tickets->beginTransaction();
        try {
            $tecnicoBloqueado = $this->tecnicos->findActivoByIdForUpdate($tecnicoId);
            if ($tecnicoBloqueado === null) {
                throw new ValidationException('VALIDACION', 'No fue posible registrar el ticket.', ['tecnico_id' => 'El tecnico seleccionado no existe o esta inactivo.'], 422);
            }
            if ($this->tecnicos->cargaActiva($tecnicoId) >= self::MAX_TICKETS_TECNICO) {
                throw new ValidationException('TOPE_CARGA', 'El tecnico ya tiene 5 tickets activos y no puede recibir mas.', ['tecnico_id' => 'El tecnico ya tiene 5 tickets activos y no puede recibir mas.'], 422);
            }
            $anio = (int) date('Y');
            $numero = $this->tickets->siguienteNumero($anio);
            $fechaLimite = $this->sla->calcularFechaLimite(
                $prioridad,
                new \DateTimeImmutable('now'),
            );
            $ticket = $this->tickets->crear([
                'usuario_id' => (int) $usuario['id'],
                'categoria_id' => $categoriaId,
                'tecnico_id' => $tecnicoId,
                'descripcion' => $descripcion,
                'prioridad' => $prioridad,
            ], $numero, $fechaLimite);
            $this->tickets->commit();
        } catch (\Throwable $e) {
            $this->tickets->rollBack();
            throw $e;
        }

        return $ticket;
    }

    /**
     * Transicion: ABIERTO -> EN CURSO -> CERRADO. No se permite saltar ni reabrir.
     *
     * @param array<string,mixed> $body
     * @return array<string,mixed>
     */
    public function cambiarEstado(string $numero, array $body): array
    {
        $ticket = $this->tickets->findRawByNumero($numero);
        if ($ticket === null) {
            throw new ValidationException('NO_ENCONTRADO', 'El ticket no existe.', [], 404);
        }

        $nuevo = (string) ($body['estado'] ?? '');
        if (!in_array($nuevo, self::ESTADOS, true)) {
            throw new ValidationException('ESTADO_INVALIDO', 'Estado invalido.', ['estado' => 'Estados permitidos: ABIERTO, EN CURSO, CERRADO.'], 422);
        }

        $anterior = $ticket['estado'];
        $valido = ($anterior === 'ABIERTO' && $nuevo === 'EN CURSO')
            || ($anterior === 'EN CURSO' && $nuevo === 'CERRADO');

        if (!$valido) {
            $mensaje = $anterior === 'CERRADO'
                ? 'Un ticket CERRADO no puede reabrirse.'
                : "Un ticket $anterior no puede pasar a $nuevo";
            throw new ValidationException('TRANSICION_INVALIDA', $mensaje, [], 409);
        }

        $solucion = trim((string) ($body['solucion'] ?? ''));
        if ($nuevo === 'CERRADO' && mb_strlen($solucion) < 5) {
            throw new ValidationException('SOLUCION_OBLIGATORIA', 'Para cerrar se requiere la solucion aplicada.', ['solucion' => 'La solucion es obligatoria.'], 422);
        }

        $observacion = trim((string) ($body['observacion'] ?? ''));
        if ($observacion === '') {
            $observacion = $nuevo === 'CERRADO' ? $solucion : 'Cambio de estado.';
        }

        $this->tickets->cambiarEstado(
            (int) $ticket['id'],
            $nuevo,
            $anterior,
            $nuevo === 'CERRADO' ? $solucion : null,
            $observacion,
        );

        return $this->detalle($numero) ?? [];
    }

    /** @param array<string,mixed> $body @return array<string,mixed> */
    public function reasignar(string $numero, array $body): array
    {
        $ticket = $this->tickets->findRawByNumero($numero);
        if ($ticket === null) {
            throw new ValidationException('NO_ENCONTRADO', 'El ticket no existe.', [], 404);
        }
        if ($ticket['estado'] === 'CERRADO') {
            throw new ValidationException('TICKET_CERRADO', 'Un ticket cerrado no puede reasignarse.', [], 409);
        }

        $nuevoId = (int) ($body['tecnico_id'] ?? 0);
        $tecnico = $this->tecnicos->findActivoById($nuevoId);
        if ($tecnico === null) {
            throw new ValidationException('TECNICO_INVALIDO', 'El tecnico no existe o esta inactivo.', ['tecnico_id' => 'Tecnico invalido.'], 422);
        }
        if ($nuevoId === $ticket['tecnico_id']) {
            throw new ValidationException('SIN_CAMBIO', 'El ticket ya esta asignado a ese tecnico.', [], 409);
        }
        if ($this->tecnicos->cargaActiva($nuevoId) >= self::MAX_TICKETS_TECNICO) {
            throw new ValidationException('TOPE_CARGA', 'El tecnico ya tiene 5 tickets activos y no puede recibir mas.', [], 409);
        }

        // Revalidacion dentro de transaccion: TicketRepository::reasignar bloquea
        // al tecnico destino (FOR UPDATE) y vuelve a contar su carga antes de asignar.
        $observacion = trim((string) ($body['observacion'] ?? ''));
        if ($observacion === '') {
            $observacion = 'Reasignacion de tecnico.';
        }

        try {
            $this->tickets->reasignar(
                (int) $ticket['id'],
                $nuevoId,
                (int) $ticket['tecnico_id'],
                $observacion,
                self::MAX_TICKETS_TECNICO,
            );
        } catch (\RuntimeException $e) {
            if ($e->getMessage() === 'TOPE_CARGA') {
                throw new ValidationException('TOPE_CARGA', 'El tecnico ya tiene 5 tickets activos y no puede recibir mas.', [], 409);
            }
            if ($e->getMessage() === 'TECNICO_NO_ACTIVO') {
                throw new ValidationException('TECNICO_INVALIDO', 'El tecnico no existe o esta inactivo.', ['tecnico_id' => 'Tecnico invalido.'], 422);
            }
            throw $e;
        }

        return $this->detalle($numero) ?? [];
    }

    /** @return list<array<string,mixed>> */
    public function tecnicos(): array
    {
        return $this->tecnicos->findActivosConCarga();
    }

    /** @return list<array<string,mixed>> */
    public function categorias(): array
    {
        return $this->categorias->findActivas();
    }

    /** Tablero resumen. @return array<string,mixed> */
    public function resumen(): array
    {
        $listado = $this->tickets->paginar([], 1, 1);
        $todos = $this->tickets->paginar([], 1, 100000);
        $porEstado = ['ABIERTO' => 0, 'EN CURSO' => 0, 'CERRADO' => 0];
        $vencidos = 0;

        foreach ($todos['data'] as $ticket) {
            $porEstado[$ticket['estado']] = ($porEstado[$ticket['estado']] ?? 0) + 1;
            $sla = $this->sla->indicador(
                $ticket['estado'],
                $ticket['prioridad'],
                $ticket['fecha_limite'],
            );
            if ($sla['vencido']) {
                $vencidos++;
            }
        }

        return [
            'total' => $listado['meta']['total'],
            'por_estado' => $porEstado,
            'vencidos' => $vencidos,
            'carga_tecnicos' => $this->tecnicos->findActivosConCarga(),
        ];
    }
}

