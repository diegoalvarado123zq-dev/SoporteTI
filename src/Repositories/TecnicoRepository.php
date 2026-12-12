<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TecnicoRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /**
     * Tecnicos activos con su carga de tickets no cerrados.
     *
     * @return list<array<string,mixed>>
     */
    public function findActivosConCarga(): array
    {
        $sql = "SELECT t.id, t.codigo, t.nombres, t.apellidos, t.especialidad,
                       (SELECT COUNT(*) FROM tickets tk
                         WHERE tk.tecnico_id = t.id AND tk.estado <> 'CERRADO') AS carga
                  FROM tecnicos t
                 WHERE t.activo = 1
                 ORDER BY carga ASC, t.id ASC";

        return $this->pdo->query($sql)->fetchAll();
    }

    /** @return array<string,mixed>|null */
    public function findActivoById(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, codigo, nombres, apellidos, especialidad
               FROM tecnicos WHERE id = :id AND activo = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /**
     * Tecnico activo bloqueado con FOR UPDATE.
     * Debe llamarse dentro de una transaccion: serializa las asignaciones
     * concurrentes al mismo tecnico y protege el tope de carga.
     *
     * @return array<string,mixed>|null
     */
    public function findActivoByIdForUpdate(int $id): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, codigo, nombres, apellidos, especialidad
               FROM tecnicos WHERE id = :id AND activo = 1 LIMIT 1 FOR UPDATE'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Carga de tickets abiertos/en curso de un tecnico. */
    public function cargaActiva(int $id): int
    {
        $stmt = $this->pdo->prepare(
            "SELECT COUNT(*) FROM tickets
              WHERE tecnico_id = :id AND estado <> 'CERRADO'"
        );
        $stmt->execute(['id' => $id]);

        return (int) $stmt->fetchColumn();
    }
}
