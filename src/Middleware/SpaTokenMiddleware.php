<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Autenticacion del proxy de la SPA.
 *
 * El navegador no conoce la API key. Envia un token aleatorio guardado en la
 * sesion PHP (cabecera X-Api-Token) desde el mismo origen. El servidor valida
 * el token y la procedencia antes de atender la peticion.
 */
final class SpaTokenMiddleware implements ApiAuth
{
    public function __construct(private readonly string $token) {}

    public function verificar(): bool
    {
        $enviado = $_SERVER['HTTP_X_API_TOKEN'] ?? '';
        if (!is_string($enviado) || $enviado === '' || $this->token === '') {
            return false;
        }
        if (!hash_equals($this->token, $enviado)) {
            return false;
        }

        // Corta peticiones originadas en otro sitio (CSRF).
        $sitio = $_SERVER['HTTP_SEC_FETCH_SITE'] ?? '';
        if ($sitio !== '' && !in_array($sitio, ['same-origin', 'none'], true)) {
            return false;
        }

        $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
        if ($origen !== '') {
            $hostOrigen = parse_url($origen, PHP_URL_HOST);
            $hostActual = explode(':', (string) ($_SERVER['HTTP_HOST'] ?? ''))[0];
            if (!is_string($hostOrigen) || strcasecmp($hostOrigen, $hostActual) !== 0) {
                return false;
            }
        }

        return true;
    }

    public function codigoError(): string
    {
        return 'SESION_INVALIDA';
    }

    public function mensajeError(): string
    {
        return 'La sesion de la aplicacion no es valida. Recargue la pagina.';
    }
}
