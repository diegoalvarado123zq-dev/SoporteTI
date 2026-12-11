<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TicketRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActiveUsuarioByCodigo(string $codigo): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, codigo FROM usuarios WHERE codigo = :codigo AND activo = 1 LIMIT 1');
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findTecnicoById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, activo FROM tecnicos WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findTecnicoByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id, activo FROM tecnicos WHERE id = :id LIMIT 1 FOR UPDATE');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findActiveTecnicoById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id FROM tecnicos WHERE id = :id AND activo = 1 LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findCategoriaById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id FROM categorias WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findActiveCategoriaById(int $id): ?array
    {
        $stmt = $this->pdo->prepare('SELECT id FROM categorias WHERE id = :id AND activo = 1 LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function nextNumero(int $anio): string
    {
        $stmt = $this->pdo->prepare('SELECT ultimo_numero FROM ticket_consecutivos WHERE anio = :anio FOR UPDATE');
        $stmt->bindValue(':anio', $anio, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch();

        if ($row === false) {
            $insert = $this->pdo->prepare('INSERT INTO ticket_consecutivos (anio, ultimo_numero) VALUES (:anio, 1)');
            $insert->bindValue(':anio', $anio, PDO::PARAM_INT);
            $insert->execute();
            $next = 1;
        } else {
            $next = ((int) $row['ultimo_numero']) + 1;
            $update = $this->pdo->prepare('UPDATE ticket_consecutivos SET ultimo_numero = :ultimo WHERE anio = :anio');
            $update->bindValue(':ultimo', $next, PDO::PARAM_INT);
            $update->bindValue(':anio', $anio, PDO::PARAM_INT);
            $update->execute();
        }

        return sprintf('TK-%d-%06d', $anio, $next);
    }

    public function createTicket(array $data): int
    {
        $sql = 'INSERT INTO tickets (numero, usuario_id, categoria_id, tecnico_id, descripcion, prioridad, estado, fecha_creacion, fecha_limite)
                VALUES (:numero, :usuario_id, :categoria_id, :tecnico_id, :descripcion, :prioridad, :estado, :fecha_creacion, :fecha_limite)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':numero', $data['numero'], PDO::PARAM_STR);
        $stmt->bindValue(':usuario_id', $data['usuario_id'], PDO::PARAM_INT);
        $stmt->bindValue(':categoria_id', $data['categoria_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tecnico_id', $data['tecnico_id'], PDO::PARAM_INT);
        $stmt->bindValue(':descripcion', $data['descripcion'], PDO::PARAM_STR);
        $stmt->bindValue(':prioridad', $data['prioridad'], PDO::PARAM_STR);
        $stmt->bindValue(':estado', $data['estado'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_creacion', $data['fecha_creacion'], PDO::PARAM_STR);
        $stmt->bindValue(':fecha_limite', $data['fecha_limite'], PDO::PARAM_STR);
        $stmt->execute();

        return (int) $this->pdo->lastInsertId();
    }

    public function createHistorial(array $data): void
    {
        $sql = 'INSERT INTO ticket_historial
                (ticket_id, tipo_evento, estado_anterior, estado_nuevo, tecnico_anterior, tecnico_nuevo, observacion)
                VALUES (:ticket_id, :tipo_evento, :estado_anterior, :estado_nuevo, :tecnico_anterior, :tecnico_nuevo, :observacion)';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':ticket_id', $data['ticket_id'], PDO::PARAM_INT);
        $stmt->bindValue(':tipo_evento', $data['tipo_evento'], PDO::PARAM_STR);
        $stmt->bindValue(':estado_anterior', $data['estado_anterior'], $data['estado_anterior'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':estado_nuevo', $data['estado_nuevo'], $data['estado_nuevo'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':tecnico_anterior', $data['tecnico_anterior'], $data['tecnico_anterior'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':tecnico_nuevo', $data['tecnico_nuevo'], $data['tecnico_nuevo'] === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
        $stmt->bindValue(':observacion', $data['observacion'], $data['observacion'] === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();
    }

    public function findByNumero(string $numero): ?array
    {
        $sql = 'SELECT t.id, t.numero, t.usuario_id, t.categoria_id, t.tecnico_id, t.descripcion, t.prioridad,
                       t.estado, t.solucion, t.fecha_creacion, t.fecha_limite, t.fecha_cierre
                FROM tickets t
                WHERE t.numero = :numero
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findByNumeroForUpdate(string $numero): ?array
    {
        $sql = 'SELECT t.id, t.numero, t.tecnico_id, t.estado, t.solucion, t.fecha_cierre
                FROM tickets t
                WHERE t.numero = :numero
                LIMIT 1
                FOR UPDATE';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function updateEstado(int $ticketId, string $estado, ?string $solucion, ?string $fechaCierre): void
    {
        $sql = 'UPDATE tickets
                SET estado = :estado, solucion = :solucion, fecha_cierre = :fecha_cierre
                WHERE id = :id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':estado', $estado, PDO::PARAM_STR);
        $stmt->bindValue(':solucion', $solucion, $solucion === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':fecha_cierre', $fechaCierre, $fechaCierre === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function updateTecnico(int $ticketId, int $tecnicoId): void
    {
        $stmt = $this->pdo->prepare('UPDATE tickets SET tecnico_id = :tecnico_id WHERE id = :id');
        $stmt->bindValue(':tecnico_id', $tecnicoId, PDO::PARAM_INT);
        $stmt->bindValue(':id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();
    }

    public function findDetailByNumero(string $numero): ?array
    {
        $sql = 'SELECT t.id, t.numero, t.descripcion, t.prioridad, t.estado, t.solucion, t.fecha_creacion, t.fecha_limite, t.fecha_cierre,
                       u.id AS usuario_id, u.codigo AS usuario_codigo, u.nombres AS usuario_nombres, u.apellidos AS usuario_apellidos,
                       u.cargo AS usuario_cargo, u.area AS usuario_area,
                       c.id AS categoria_id, c.nombres AS categoria_nombre,
                       te.id AS tecnico_id, te.codigo AS tecnico_codigo, te.nombres AS tecnico_nombres, te.apellidos AS tecnico_apellidos,
                       te.especialidad AS tecnico_especialidad
                FROM tickets t
                INNER JOIN usuarios u ON u.id = t.usuario_id
                INNER JOIN categorias c ON c.id = t.categoria_id
                INNER JOIN tecnicos te ON te.id = t.tecnico_id
                WHERE t.numero = :numero
                LIMIT 1';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':numero', $numero, PDO::PARAM_STR);
        $stmt->execute();
        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }

    public function findHistorialByTicketId(int $ticketId): array
    {
        $sql = 'SELECT h.id, h.tipo_evento, h.estado_anterior, h.estado_nuevo, h.observacion, h.fecha_evento,
                       h.tecnico_anterior, ta.nombres AS tecnico_anterior_nombres, ta.apellidos AS tecnico_anterior_apellidos,
                       h.tecnico_nuevo, tn.nombres AS tecnico_nuevo_nombres, tn.apellidos AS tecnico_nuevo_apellidos
                FROM ticket_historial h
                LEFT JOIN tecnicos ta ON ta.id = h.tecnico_anterior
                LEFT JOIN tecnicos tn ON tn.id = h.tecnico_nuevo
                WHERE h.ticket_id = :ticket_id
                ORDER BY h.fecha_evento ASC, h.id ASC';
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':ticket_id', $ticketId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        $base = $this->buildSearchBase($filters);
        $sql = 'SELECT t.id, t.numero, t.descripcion, t.prioridad, t.estado, t.fecha_creacion, t.fecha_limite, t.fecha_cierre,
                       u.codigo AS usuario_codigo, u.nombres AS usuario_nombres, u.apellidos AS usuario_apellidos,
                       c.nombres AS categoria_nombre,
                       te.id AS tecnico_id, te.nombres AS tecnico_nombres, te.apellidos AS tecnico_apellidos
                FROM tickets t
                INNER JOIN usuarios u ON u.id = t.usuario_id
                INNER JOIN categorias c ON c.id = t.categoria_id
                INNER JOIN tecnicos te ON te.id = t.tecnico_id
                ' . $base['where'] . '
                ORDER BY t.fecha_creacion DESC
                LIMIT :limit OFFSET :offset';

        $stmt = $this->pdo->prepare($sql);
        foreach ($base['params'] as $name => $param) {
            $stmt->bindValue($name, $param['value'], $param['type']);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countSearch(array $filters): int
    {
        $base = $this->buildSearchBase($filters);
        $sql = 'SELECT COUNT(*)
                FROM tickets t
                INNER JOIN usuarios u ON u.id = t.usuario_id
                INNER JOIN categorias c ON c.id = t.categoria_id
                INNER JOIN tecnicos te ON te.id = t.tecnico_id
                ' . $base['where'];
        $stmt = $this->pdo->prepare($sql);
        foreach ($base['params'] as $name => $param) {
            $stmt->bindValue($name, $param['value'], $param['type']);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    private function buildSearchBase(array $filters): array
    {
        $conditions = [];
        $params = [];

        if (isset($filters['estado'])) {
            $conditions[] = 't.estado = :estado';
            $params[':estado'] = ['value' => $filters['estado'], 'type' => PDO::PARAM_STR];
        }
        if (isset($filters['prioridad'])) {
            $conditions[] = 't.prioridad = :prioridad';
            $params[':prioridad'] = ['value' => $filters['prioridad'], 'type' => PDO::PARAM_STR];
        }
        if (isset($filters['tecnico_id'])) {
            $conditions[] = 't.tecnico_id = :tecnico_id';
            $params[':tecnico_id'] = ['value' => $filters['tecnico_id'], 'type' => PDO::PARAM_INT];
        }
        if (isset($filters['q'])) {
            $conditions[] = '(t.numero LIKE :q OR t.descripcion LIKE :q OR u.codigo LIKE :q OR u.nombres LIKE :q OR u.apellidos LIKE :q)';
            $params[':q'] = ['value' => '%' . $filters['q'] . '%', 'type' => PDO::PARAM_STR];
        }

        $where = $conditions === [] ? '' : 'WHERE ' . implode(' AND ', $conditions);
        return ['where' => $where, 'params' => $params];
    }
}