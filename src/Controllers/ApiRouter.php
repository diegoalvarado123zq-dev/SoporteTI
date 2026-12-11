<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Database\Conexion;
use App\Middleware\ApiKeyMiddleware;
use App\Repositories\CategoriaRepository;
use App\Repositories\TecnicoRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UsuarioRepository;
use App\Services\CategoriaService;
use App\Services\TecnicoService;
use App\Services\TicketService;
use App\Services\UsuarioService;
use Throwable;

final class ApiRouter
{
    public function __construct(
        private readonly array $config,
        private readonly string $route,
        private readonly string $method
    ) {
    }

    public function dispatch(): void
    {
        ApiKeyMiddleware::assert((string) ($this->config['api_key'] ?? ''));

        try {
            $conexion = new Conexion($this->config['db']);
            $pdo = $conexion->conectar();

            if ($this->method === 'GET' && preg_match('#^/api/usuarios/([A-Za-z0-9_-]+)$#', $this->route, $matches)) {
                $controller = new UsuarioController(new UsuarioService(new UsuarioRepository($pdo)));
                $controller->showByCodigo($matches[1]);
            }

            if ($this->method === 'GET' && $this->route === '/api/tecnicos') {
                $controller = new TecnicoController(new TecnicoService(new TecnicoRepository($pdo)));
                $controller->index();
            }

            if ($this->method === 'GET' && $this->route === '/api/categorias') {
                $controller = new CategoriaController(new CategoriaService(new CategoriaRepository($pdo)));
                $controller->index();
            }

            if ($this->method === 'GET' && $this->route === '/api/tickets') {
                $ticketRepo = new TicketRepository($pdo);
                $controller = new TicketController(new TicketService($pdo, $ticketRepo, new TecnicoRepository($pdo)));
                $controller->index($_GET);
            }

            if ($this->method === 'POST' && $this->route === '/api/tickets') {
                $ticketRepo = new TicketRepository($pdo);
                $controller = new TicketController(new TicketService($pdo, $ticketRepo, new TecnicoRepository($pdo)));
                $controller->store();
            }

            if ($this->method === 'GET' && preg_match('#^/api/tickets/(TK-\d{4}-\d{6})$#', $this->route, $matches)) {
                $ticketRepo = new TicketRepository($pdo);
                $controller = new TicketController(new TicketService($pdo, $ticketRepo, new TecnicoRepository($pdo)));
                $controller->show($matches[1]);
            }

            if ($this->method === 'PATCH' && preg_match('#^/api/tickets/(TK-\d{4}-\d{6})/estado$#', $this->route, $matches)) {
                $ticketRepo = new TicketRepository($pdo);
                $controller = new TicketController(new TicketService($pdo, $ticketRepo, new TecnicoRepository($pdo)));
                $controller->changeEstado($matches[1]);
            }

            if ($this->method === 'PATCH' && preg_match('#^/api/tickets/(TK-\d{4}-\d{6})/tecnico$#', $this->route, $matches)) {
                $ticketRepo = new TicketRepository($pdo);
                $controller = new TicketController(new TicketService($pdo, $ticketRepo, new TecnicoRepository($pdo)));
                $controller->changeTecnico($matches[1]);
            }

            ApiResponder::error(404, 'NOT_FOUND', 'Ruta de API no encontrada.');
        } catch (Throwable $e) {
            error_log($e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            ApiResponder::error(500, 'INTERNAL_SERVER_ERROR', 'Ocurrio un error interno en el servidor.');
        }
    }
}