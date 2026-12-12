<?php

declare(strict_types=1);

/**
 * Punto de entrada unico de la API REST.
 * Toda la informacion de la SPA se obtiene aqui, nunca por SQL en las vistas.
 */

spl_autoload_register(static function (string $clase): void {
    $prefijo = 'App\\';
    if (!str_starts_with($clase, $prefijo)) {
        return;
    }
    $relativa = substr($clase, strlen($prefijo));
    $archivo = dirname(__DIR__, 2) . '/src/' . str_replace('\\', '/', $relativa) . '.php';
    if (is_file($archivo)) {
        require_once $archivo;
    }
});

use App\Controllers\ApiResponder;
use App\Controllers\ApiRouter;
use App\Database\Conexion;
use App\Middleware\ApiKeyMiddleware;
use App\Repositories\CategoriaRepository;
use App\Repositories\TecnicoRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UsuarioRepository;
use App\Services\SlaService;
use App\Services\TicketService;
use App\Services\UsuarioService;

$configFile = dirname(__DIR__, 2) . '/config/config.php';
if (!is_file($configFile)) {
    ApiResponder::error(500, 'CONFIG_FALTANTE', 'Copie config/config.example.php a config/config.php.');
    return;
}

try {
    /** @var array{db:array<string,mixed>,api_key:string,timezone:string} $config */
    $config = require $configFile;
    $pdo = Conexion::crear($config);

    $usuarios = new UsuarioRepository($pdo);
    $tecnicos = new TecnicoRepository($pdo);
    $categorias = new CategoriaRepository($pdo);
    $tickets = new TicketRepository($pdo);
    $sla = new SlaService();

    $ticketService = new TicketService($tickets, $usuarios, $tecnicos, $categorias, $sla);
    $usuarioService = new UsuarioService($usuarios);
    $auth = new ApiKeyMiddleware((string) $config['api_key']);

    $metodo = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

    // Soportar dos formas de invocacion:
    //   /api/tickets  (servidor embebido, reescritura) -> PATH_INFO = /tickets
    //   /prueba_tickets/public/api/index.php/tickets   (Apache/XAMPP) -> PATH_INFO = /tickets
    $pathInfo = $_SERVER['PATH_INFO'] ?? '';
    if ($pathInfo === '') {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_contains($uri, '/api/')) {
            $pathInfo = substr($uri, strpos($uri, '/api/') + 4);
        } else {
            $pathInfo = '/';
        }
    }

    (new ApiRouter($ticketService, $sla, $usuarioService, $auth))->despachar($metodo, $pathInfo);
} catch (\Throwable) {
    ApiResponder::error(500, 'ERROR_INTERNO', 'Ocurrio un error inesperado.');
}
