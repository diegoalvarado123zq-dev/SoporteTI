<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class UsuarioRepository
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function findByCodigo(string $codigo): ?array
    {
        $sql = 'SELECT id, codigo, nombres, apellidos, cargo, area, activo
                FROM usuarios
                WHERE codigo = :codigo
                LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':codigo', $codigo, PDO::PARAM_STR);
        $stmt->execute();

        $row = $stmt->fetch();
        return $row === false ? null : $row;
    }
}