<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TicketRepository
{
    private const COLUMNAS = 'tk.id, tk.numero, CONCAT(u.nombres, " ", u.apellidos) AS usuario,
        c.nombres AS categoria, tk.prioridad,
        CONCAT(t.nombres, " ", t.apellidos) AS tecnico, tk.estado,
        tk.fecha_creacion, tk.fecha_limite, tk.descripcion, tk.solucion,
        tk.usuario_id, tk.categoria_id, tk.tecnico_id, tk.fecha_cierre';

    public function __construct(private readonly PDO $pdo) {}

    /**
     * @param array{estado?:string,prioridad?:string,tecnico?:string,q?:string} $filtros
     * @return array{data:list<array<string,mixed>>,meta:array<string,int>}
     */
    public function paginar(array $filtros, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if (($filtros['estado'] ?? '') !== '') {
            $where[] = 'tk.estado = :estado';
            $params['estado'] = $filtros['estado'];
        }
        if (($filtros['prioridad'] ?? '') !== '') {
            $where[] = 'tk.prioridad = :prioridad';
            $params['prioridad'] = $filtros['prioridad'];
        }
        if (($filtros['tecnico'] ?? '') !== '') {
            $where[] = 'tk.tecnico_id = :tecnico';
            $params['tecnico'] = (int) $filtros['tecnico'];
        }
        if (($filtros['q'] ?? '') !== '') {
            // PDO con prepares nativos no permite reutilizar un marcador: uno por columna.
            $where[] = '(tk.numero LIKE :q1 OR u.nombres LIKE :q2 OR u.apellidos LIKE :q3)';
            $patron = '%' . $filtros['q'] . '%';
            $params['q1'] = $patron;
            $params['q2'] = $patron;
            $params['q3'] = $patron;
        }

        $condicion = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $from = 'FROM tickets tk
                 JOIN usuarios u ON u.id = tk.usuario_id
                 JOIN categorias c ON c.id = tk.categoria_id
                 JOIN tecnicos t ON t.id = tk.tecnico_id';

        $count = $this->pdo->prepare("SELECT COUNT(*) $from $condicion");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $sql = "SELECT " . self::COLUMNAS . " $from $condicion
                ORDER BY tk.fecha_creacion DESC, tk.id DESC
                LIMIT :limite OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':limite', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return [
            'data' => $stmt->fetchAll(),
            'meta' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
            ],
        ];
    }

    /** @return array<string,mixed>|null */
    public function findByNumero(string $numero): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT ' . self::COLUMNAS . '
               FROM tickets tk
               JOIN usuarios u ON u.id = tk.usuario_id
               JOIN categorias c ON c.id = tk.categoria_id
               JOIN tecnicos t ON t.id = tk.tecnico_id
              WHERE tk.numero = :numero LIMIT 1'
        );
        $stmt->execute(['numero' => $numero]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** @return list<array<string,mixed>> */
    public function historial(int $ticketId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT h.tipo_evento, h.estado_anterior, h.estado_nuevo,
                    ta.codigo AS tecnico_anterior, tn.codigo AS tecnico_nuevo,
                    h.observacion, h.fecha_evento
               FROM ticket_historial h
               LEFT JOIN tecnicos ta ON ta.id = h.tecnico_anterior
               LEFT JOIN tecnicos tn ON tn.id = h.tecnico_nuevo
              WHERE h.ticket_id = :id
              ORDER BY h.fecha_evento ASC, h.id ASC'
        );
        $stmt->execute(['id' => $ticketId]);

        return $stmt->fetchAll();
    }

    /**
     * Crea un ticket y su evento de creacion en una sola transaccion.
     * El consecutivo se bloquea con FOR UPDATE: dos registros concurrentes
     * nunca pueden obtener el mismo numero.
     *
     * @return array<string,mixed>
     */
    public function crear(array $datos, string $numero, string $fechaLimite): array
    {
        // La transaccion la gestiona TicketService (incluye el consecutivo).
        $stmt = $this->pdo->prepare(
            'INSERT INTO tickets (numero, usuario_id, categoria_id, tecnico_id,
                descripcion, prioridad, estado, fecha_creacion, fecha_limite)
             VALUES (:numero, :usuario_id, :categoria_id, :tecnico_id,
                :descripcion, :prioridad, "ABIERTO", NOW(), :fecha_limite)'
        );
        $stmt->execute([
            'numero' => $numero,
            'usuario_id' => $datos['usuario_id'],
            'categoria_id' => $datos['categoria_id'],
            'tecnico_id' => $datos['tecnico_id'],
            'descripcion' => $datos['descripcion'],
            'prioridad' => $datos['prioridad'],
            'fecha_limite' => $fechaLimite,
        ]);
        $id = (int) $this->pdo->lastInsertId();

        $hist = $this->pdo->prepare(
            'INSERT INTO ticket_historial (ticket_id, tipo_evento, estado_nuevo,
                tecnico_nuevo, observacion)
             VALUES (:id, "CREACION", "ABIERTO", :tecnico, :obs)'
        );
        $hist->execute([
            'id' => $id,
            'tecnico' => $datos['tecnico_id'],
            'obs' => 'Ticket registrado por el auxiliar de TI.',
        ]);

        return $this->findByNumero($numero) ?? [];
    }

    /** Reserva el siguiente consecutivo del anio dentro de la transaccion. */
    public function siguienteNumero(int $anio): string
    {
        // Asegura la fila del anio: en el cambio de anio (o en una base nueva)
        // todavia no existe. INSERT IGNORE no toca el contador si ya existe.
        $this->pdo->prepare(
            'INSERT IGNORE INTO ticket_consecutivos (anio, ultimo_numero) VALUES (:anio, 0)'
        )->execute(['anio' => $anio]);

        $stmt = $this->pdo->prepare(
            'SELECT ultimo_numero FROM ticket_consecutivos WHERE anio = :anio FOR UPDATE'
        );
        $stmt->execute(['anio' => $anio]);
        $ultimo = (int) $stmt->fetchColumn();

        $next = $ultimo + 1;
        $upd = $this->pdo->prepare(
            'UPDATE ticket_consecutivos SET ultimo_numero = :next WHERE anio = :anio'
        );
        $upd->execute(['next' => $next, 'anio' => $anio]);

        return sprintf('TK-%d-%06d', $anio, $next);
    }

    public function beginTransaction(): void
    {
        $this->pdo->beginTransaction();
    }

    public function commit(): void
    {
        $this->pdo->commit();
    }

    public function rollBack(): void
    {
        if ($this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    /** @return array{id:int,estado:string,tecnico_id:int}|null */
    public function findRawByNumero(string $numero): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, estado, tecnico_id FROM tickets WHERE numero = :numero LIMIT 1'
        );
        $stmt->execute(['numero' => $numero]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        return ['id' => (int) $row['id'], 'estado' => $row['estado'], 'tecnico_id' => (int) $row['tecnico_id']];
    }

    public function cambiarEstado(
        int $id,
        string $estado,
        string $estadoAnterior,
        ?string $solucion,
        string $observacion,
    ): void {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                'UPDATE tickets SET estado = :estado, solucion = :solucion,
                    fecha_cierre = IF(:cerrado = 1, NOW(), NULL)
                  WHERE id = :id'
            );
            $stmt->execute([
                'estado' => $estado,
                'solucion' => $solucion,
                'cerrado' => $estado === 'CERRADO' ? 1 : 0,
                'id' => $id,
            ]);

            $hist = $this->pdo->prepare(
                'INSERT INTO ticket_historial (ticket_id, tipo_evento, estado_anterior,
                    estado_nuevo, observacion)
                 VALUES (:id, "CAMBIO_ESTADO", :anterior, :nuevo, :obs)'
            );
            $hist->execute([
                'id' => $id,
                'anterior' => $estadoAnterior,
                'nuevo' => $estado,
                'obs' => $observacion,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }

    public function reasignar(int $id, int $tecnicoId, int $anteriorId, string $observacion, int $maxActivos = 0): void
    {
        $this->pdo->beginTransaction();
        try {
            if ($maxActivos > 0) {
                // Bloquea la fila del tecnico destino y revalida el tope dentro
                // de la transaccion: dos reasignaciones simultaneas no pueden
                // superar el limite. El servicio traduce el retorno a 409.
                $stmt = $this->pdo->prepare('SELECT id FROM tecnicos WHERE id = :id AND activo = 1 FOR UPDATE');
                $stmt->execute(['id' => $tecnicoId]);
                if ($stmt->fetchColumn() === false) {
                    $this->pdo->rollBack();
                    throw new \RuntimeException('TECNICO_NO_ACTIVO');
                }
                $cnt = $this->pdo->prepare("SELECT COUNT(*) FROM tickets WHERE tecnico_id = :id AND estado <> 'CERRADO'");
                $cnt->execute(['id' => $tecnicoId]);
                if ((int) $cnt->fetchColumn() >= $maxActivos) {
                    $this->pdo->rollBack();
                    throw new \RuntimeException('TOPE_CARGA');
                }
            }
            $this->pdo->prepare('UPDATE tickets SET tecnico_id = :tid WHERE id = :id')
                ->execute(['tid' => $tecnicoId, 'id' => $id]);
            $this->pdo->prepare(
                'INSERT INTO ticket_historial (ticket_id, tipo_evento, tecnico_anterior,
                    tecnico_nuevo, observacion)
                 VALUES (:id, "REASIGNACION", :antes, :despues, :obs)'
            )->execute([
                'id' => $id,
                'antes' => $anteriorId,
                'despues' => $tecnicoId,
                'obs' => $observacion,
            ]);
            $this->pdo->commit();
        } catch (\Throwable $e) {
            $this->rollBack();
            throw $e;
        }
    }
}
