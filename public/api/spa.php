<?php

declare(strict_types=1);

/**
 * Proxy de la API para la SPA.
 *
 * El navegador nunca recibe la API key. Envia la cookie de sesion de la SPA y
 * el token aleatorio X-Api-Token que public/index.php guardo en esa sesion.
 * Si ambos son validos y la peticion viene del mismo origen, el router atiende
 * la peticion con la clave privada del servidor.
 *
 * Limite conocido: no es autenticacion de usuarios. Cualquier persona que abra
 * la aplicacion obtiene una sesion. Para produccion se requiere login.
 */

require dirname(__DIR__, 2) . '/src/autoload.php';

use App\Controllers\ApiBootstrap;
use App\Controllers\ApiResponder;
use App\Middleware\SpaTokenMiddleware;

session_name('soporteti_spa');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

try {
    $token = $_SESSION['api_token'] ?? '';
    $token = is_string($token) ? $token : '';

    $config = ApiBootstrap::config();
    $router = ApiBootstrap::router($config, new SpaTokenMiddleware($token));
    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    $router->despachar($metodo, ApiBootstrap::pathInfo());
} catch (\Throwable) {
    ApiResponder::error(500, 'ERROR_INTERNO', 'Ocurrio un error inesperado.');
}
