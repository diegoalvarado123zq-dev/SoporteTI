<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TecnicoRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActive(): array
    {
        $sql = "SELECT t.id, t.codigo, t.nombres, t.apellidos, t.especialidad,
                       COALESCE(SUM(CASE WHEN tk.estado IN ('ABIERTO','EN CURSO') THEN 1 ELSE 0 END), 0) AS tickets_activos
                FROM tecnicos t
                LEFT JOIN tickets tk ON tk.tecnico_id = t.id
                WHERE t.activo = 1
                GROUP BY t.id, t.codigo, t.nombres, t.apellidos, t.especialidad
                ORDER BY tickets_activos ASC, t.apellidos ASC, t.nombres ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function countActiveTicketsForUpdate(int $tecnicoId): int
    {
        $sql = "SELECT COUNT(*) FROM tickets WHERE tecnico_id = :tecnico_id AND estado IN ('ABIERTO','EN CURSO') FOR UPDATE";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':tecnico_id', $tecnicoId, PDO::PARAM_INT);
        $stmt->execute();
        return (int) $stmt->fetchColumn();
    }
}