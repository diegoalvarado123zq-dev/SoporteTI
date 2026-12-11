<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\CategoriaRepository;

final class CategoriaService
{
    public function __construct(private readonly CategoriaRepository $repository)
    {
    }

    public function listarActivas(): array
    {
        $items = [];
        foreach ($this->repository->findActive() as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'nombres' => $row['nombres'],
                'descripcion' => $row['descripcion'],
            ];
        }
        return $items;
    }
}