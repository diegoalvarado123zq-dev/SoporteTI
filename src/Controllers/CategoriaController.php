<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\CategoriaService;

final class CategoriaController
{
    public function __construct(private readonly CategoriaService $service)
    {
    }

    public function index(): void
    {
        ApiResponder::json(200, ['data' => $this->service->listarActivas()]);
    }
}