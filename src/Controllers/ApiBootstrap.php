<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Conexion;
use App\Middleware\ApiAuth;
use App\Repositories\CategoriaRepository;
use App\Repositories\TecnicoRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UsuarioRepository;
use App\Services\SlaService;
use App\Services\TicketService;
use App\Services\UsuarioService;

/**
 * Arranque unico de la API REST.
 *
 * Lo usan dos entradas:
 *   public/api/index.php  -> consumidores externos con X-API-Key
 *   public/api/spa.php    -> interfaz web con token de sesion
 */
final class ApiBootstrap
{
    /** @param array{db:array<string,mixed>,api_key:string,timezone:string} $config */
    public static function router(array $config, ApiAuth $auth): ApiRouter
    {
        $pdo = Conexion::crear($config);

        $usuarios = new UsuarioRepository($pdo);
        $tecnicos = new TecnicoRepository($pdo);
        $categorias = new CategoriaRepository($pdo);
        $tickets = new TicketRepository($pdo);
        $sla = new SlaService();

        $ticketService = new TicketService($tickets, $usuarios, $tecnicos, $categorias, $sla);
        $usuarioService = new UsuarioService($usuarios);

        return new ApiRouter($ticketService, $sla, $usuarioService, $auth);
    }

    /** Ruta solicitada despues de /api/. Admite PATH_INFO y REQUEST_URI. */
    public static function pathInfo(): string
    {
        $pathInfo = $_SERVER['PATH_INFO'] ?? '';
        if ($pathInfo !== '') {
            return $pathInfo;
        }

        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        if (str_contains($uri, '/api/')) {
            return substr($uri, strpos($uri, '/api/') + 4);
        }

        return '/';
    }

    /** @return array{db:array<string,mixed>,api_key:string,timezone:string} */
    public static function config(): array
    {
        $file = dirname(__DIR__, 2) . '/config/config.php';
        if (!is_file($file)) {
            ApiResponder::error(500, 'CONFIG_FALTANTE', 'Copie config/config.example.php a config/config.php.');
            exit;
        }

        /** @var array{db:array<string,mixed>,api_key:string,timezone:string} $config */
        $config = require $file;

        return $config;
    }
}
