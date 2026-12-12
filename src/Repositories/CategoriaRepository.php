<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoriaRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return list<array<string,mixed>> */
    public function findActivas(): array
    {
        return $this->pdo->query(
            'SELECT id, nombres FROM categorias WHERE activo = 1 ORDER BY nombres'
        )->fetchAll();
    }

    public function existeActiva(int $id): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT 1 FROM categorias WHERE id = :id AND activo = 1 LIMIT 1'
        );
        $stmt->execute(['id' => $id]);

        return $stmt->fetchColumn() !== false;
    }
}
