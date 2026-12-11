<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TecnicoRepository;

final class TecnicoService
{
    public function __construct(private readonly TecnicoRepository $repository)
    {
    }

    public function listarActivos(): array
    {
        $rows = $this->repository->findActive();
        $items = [];

        foreach ($rows as $row) {
            $items[] = [
                'id' => (int) $row['id'],
                'codigo' => $row['codigo'],
                'nombres' => $row['nombres'],
                'apellidos' => $row['apellidos'],
                'nombre_completo' => trim($row['nombres'] . ' ' . $row['apellidos']),
                'especialidad' => $row['especialidad'],
                'tickets_activos' => (int) $row['tickets_activos'],
            ];
        }

        return $items;
    }
}