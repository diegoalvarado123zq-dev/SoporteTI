<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UsuarioRepository;
use InvalidArgumentException;
use RuntimeException;

final class UsuarioService
{
    public function __construct(private readonly UsuarioRepository $repository)
    {
    }

    public function obtenerPorCodigo(string $codigo): array
    {
        $codigo = trim($codigo);
        if ($codigo === '' || strlen($codigo) > 20 || !preg_match('/^[A-Za-z0-9_-]+$/', $codigo)) {
            throw new InvalidArgumentException('El codigo de usuario no es valido.');
        }

        $usuario = $this->repository->findByCodigo($codigo);
        if ($usuario === null) {
            throw new RuntimeException('USUARIO_NO_ENCONTRADO');
        }

        return [
            'codigo' => $usuario['codigo'],
            'nombres' => $usuario['nombres'],
            'apellidos' => $usuario['apellidos'],
            'nombre_completo' => trim($usuario['nombres'] . ' ' . $usuario['apellidos']),
            'cargo' => $usuario['cargo'],
            'area' => $usuario['area'],
            'activo' => (int) $usuario['activo'] === 1,
        ];
    }
}