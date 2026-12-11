<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\TecnicoService;

final class TecnicoController
{
    public function __construct(private readonly TecnicoService $service)
    {
    }

    public function index(): void
    {
        $tecnicos = $this->service->listarActivos();
        ApiResponder::json(200, ['data' => $tecnicos]);
    }
}