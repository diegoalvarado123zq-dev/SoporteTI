<?php

declare(strict_types=1);

use App\Controllers\ApiResponder;
use App\Controllers\ApiRouter;

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    $baseDir = __DIR__ . '/../src/';

    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = $baseDir . $relative . '.php';

    if (is_file($file)) {
        require $file;
    }
});

$requestUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

// Soporta despliegue en /prueba_tickets/public o en docroot apuntando a /public
$prefix = $baseDir;
if (str_ends_with($baseDir, '/public')) {
    $prefix = substr($baseDir, 0, -strlen('/public'));
}
if ($prefix !== '' && str_starts_with($requestUri, $prefix)) {
    $route = substr($requestUri, strlen($prefix));
} else {
    $route = $requestUri;
}
$route = '/' . trim($route, '/');
if ($route === '//') {
    $route = '/';
}
$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

set_exception_handler(static function (Throwable $e): void {
    error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    ApiResponder::error(500, 'INTERNAL_SERVER_ERROR', 'Ocurrio un error interno en el servidor.');
});

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});

$configFile = __DIR__ . '/../config/conf.php';
if (!is_file($configFile)) {
    if (str_starts_with($route, '/api')) {
        ApiResponder::error(500, 'CONFIG_MISSING', 'Archivo de configuracion no encontrado.');
    }
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Configuracion no encontrada.';
    exit;
}

$config = require $configFile;

if (!str_starts_with($route, '/api')) {
    if ($route === '/' || $route === '') {
        require __DIR__ . '/views/index.php';
        exit;
    }
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Pagina no encontrada';
    exit;
}

$router = new ApiRouter($config, $route, $method);
$router->dispatch();