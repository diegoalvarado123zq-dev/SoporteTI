<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\UsuarioRepository;

/** Servicio de apoyo para la busqueda del solicitante durante la captura. */
final class UsuarioService
{
    public function __construct(private readonly UsuarioRepository $usuarios) {}

    /** @return array<string,mixed>|null */
    public function buscarActivo(string $codigo): ?array
    {
        $codigo = trim($codigo);

        return $codigo === '' ? null : $this->usuarios->findByCodigoActivo($codigo);
    }
}
