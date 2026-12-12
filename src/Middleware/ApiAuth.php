<?php

declare(strict_types=1);

namespace App\Middleware;

/** Contrato comun de autenticacion para la API REST. */
interface ApiAuth
{
    public function verificar(): bool;

    /** Codigo de error que se devuelve cuando la autenticacion falla. */
    public function codigoError(): string;

    /** Mensaje publico que se devuelve cuando la autenticacion falla. */
    public function mensajeError(): string;
}
