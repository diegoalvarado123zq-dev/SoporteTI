<?php

declare(strict_types=1);

namespace App\Middleware;

final class ApiKeyMiddleware
{
    public function __construct(private readonly string $apiKey) {}

    public function verificar(): bool
    {
        $clave = $_SERVER['HTTP_X_API_KEY'] ?? '';
        if (!is_string($clave) || $clave === '') {
            return false;
        }

        return hash_equals($this->apiKey, $clave);
    }
}
