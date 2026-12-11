<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoriaRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findActive(): array
    {
        $stmt = $this->pdo->prepare('SELECT id, nombres, descripcion FROM categorias WHERE activo = 1 ORDER BY nombres ASC');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}