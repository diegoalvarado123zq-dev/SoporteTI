<?php

declare(strict_types=1);

/**
 * Punto de entrada de la API REST para consumidores externos.
 * Exige el encabezado X-API-Key en todas las peticiones.
 * La SPA no usa este archivo: usa public/api/spa.php.
 */

require dirname(__DIR__, 2) . '/src/autoload.php';

use App\Controllers\ApiBootstrap;
use App\Controllers\ApiResponder;
use App\Middleware\ApiKeyMiddleware;

try {
    $config = ApiBootstrap::config();
    $router = ApiBootstrap::router($config, new ApiKeyMiddleware((string) $config['api_key']));
    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    $router->despachar($metodo, ApiBootstrap::pathInfo());
} catch (\Throwable) {
    ApiResponder::error(500, 'ERROR_INTERNO', 'Ocurrio un error inesperado.');
}
