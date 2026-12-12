<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UsuarioRepository
{
    public function __construct(private readonly PDO $pdo) {}

    /** @return array<string,mixed>|null */
    public function findByCodigoActivo(string $codigo): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, codigo, nombres, apellidos, cargo, area
               FROM usuarios
              WHERE codigo = :codigo AND activo = 1
              LIMIT 1'
        );
        $stmt->execute(['codigo' => $codigo]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }
}
