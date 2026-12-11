<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\UsuarioService;
use InvalidArgumentException;
use RuntimeException;

final class UsuarioController
{
    public function __construct(private readonly UsuarioService $service)
    {
    }

    public function showByCodigo(string $codigo): void
    {
        try {
            $usuario = $this->service->obtenerPorCodigo($codigo);
            ApiResponder::json(200, ['data' => $usuario]);
        } catch (InvalidArgumentException $e) {
            ApiResponder::error(400, 'VALIDATION_ERROR', $e->getMessage(), ['codigo' => $e->getMessage()]);
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'USUARIO_NO_ENCONTRADO') {
                ApiResponder::error(404, 'USER_NOT_FOUND', 'Usuario no encontrado.', ['codigo' => $codigo]);
            }
            throw $e;
        }
    }
}