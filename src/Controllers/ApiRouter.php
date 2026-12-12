<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\ApiKeyMiddleware;
use App\Services\SlaService;
use App\Services\TicketService;
use App\Services\UsuarioService;
use App\Services\ValidationException;

final class ApiRouter
{
    public function __construct(
        private readonly TicketService $service,
        private readonly SlaService $sla,
        private readonly UsuarioService $usuarios,
        private readonly ApiKeyMiddleware $auth,
    ) {}

    public function despachar(string $metodo, string $ruta): void
    {
        if (!$this->auth->verificar()) {
            ApiResponder::error(401, 'SIN_API_KEY', 'Se requiere una clave X-API-Key valida.');
            return;
        }

        try {
            $this->enrutar($metodo, $ruta);
        } catch (ValidationException $e) {
            ApiResponder::error($e->status, $e->errorCode, $e->getMessage(), $e->fields);
        } catch (\Throwable $e) {
            // No filtrar detalles internos al cliente.
            error_log('[API] ' . $e->getMessage() . ' en ' . $e->getFile() . ':' . $e->getLine());
            ApiResponder::error(500, 'ERROR_INTERNO', 'Ocurrio un error inesperado.');
        }
    }

    private function enrutar(string $metodo, string $ruta): void
    {
        $ruta = '/' . trim($ruta, '/');

        if ($metodo === 'GET' && $ruta === '/tickets') {
            $filtros = [
                'estado' => $this->query('estado'),
                'prioridad' => $this->query('prioridad'),
                'tecnico' => $this->query('tecnico'),
                'q' => $this->query('q'),
            ];
            $page = max(1, (int) $this->query('page', '1'));
            $perPage = (int) $this->query('per_page', '10');
            ApiResponder::json(200, $this->service->listar($filtros, $page, $perPage));
            return;
        }

        if ($metodo === 'POST' && $ruta === '/tickets') {
            $body = $this->body();
            ApiResponder::json(201, $this->service->crear($body));
            return;
        }

        if (preg_match('#^/tickets/([^/]+)/estado$#', $ruta, $m) === 1 && $metodo === 'PATCH') {
            $body = $this->body();
            if (!isset($body['estado'])) {
                ApiResponder::error(422, 'VALIDACION', 'El estado es obligatorio.', ['estado' => 'Campo requerido.']);
                return;
            }
            ApiResponder::json(200, $this->service->cambiarEstado(rawurldecode($m[1]), $body));
            return;
        }

        if (preg_match('#^/tickets/([^/]+)/tecnico$#', $ruta, $m) === 1 && $metodo === 'PATCH') {
            $body = $this->body();
            if (!isset($body['tecnico_id'])) {
                ApiResponder::error(422, 'VALIDACION', 'El tecnico es obligatorio.', ['tecnico_id' => 'Campo requerido.']);
                return;
            }
            ApiResponder::json(200, $this->service->reasignar(rawurldecode($m[1]), $body));
            return;
        }

        if (preg_match('#^/tickets/([^/]+)$#', $ruta, $m) === 1 && $metodo === 'GET') {
            $ticket = $this->service->detalle(rawurldecode($m[1]));
            if ($ticket === null) {
                ApiResponder::error(404, 'NO_ENCONTRADO', 'El ticket no existe.');
                return;
            }
            ApiResponder::json(200, $ticket);
            return;
        }

        if (preg_match('#^/usuarios/([^/]+)$#', $ruta, $m) === 1 && $metodo === 'GET') {
            $usuario = $this->usuarios->buscarActivo(rawurldecode($m[1]));
            if ($usuario === null) {
                ApiResponder::error(404, 'NO_ENCONTRADO', 'El usuario no existe o esta inactivo.');
                return;
            }
            ApiResponder::json(200, $usuario);
            return;
        }

        if ($metodo === 'GET' && $ruta === '/tecnicos') {
            ApiResponder::json(200, ['data' => $this->service->tecnicos()]);
            return;
        }

        if ($metodo === 'GET' && $ruta === '/categorias') {
            ApiResponder::json(200, ['data' => $this->service->categorias()]);
            return;
        }

        if ($metodo === 'GET' && $ruta === '/resumen') {
            ApiResponder::json(200, $this->service->resumen());
            return;
        }

        ApiResponder::error(404, 'RUTA_NO_ENCONTRADA', 'La ruta solicitada no existe.');
    }

    private function query(string $key, string $default = ''): string
    {
        $valor = $_GET[$key] ?? $default;

        return is_string($valor) ? trim($valor) : $default;
    }

    /** @return array<string,mixed> */
    private function body(): array
    {
        $raw = file_get_contents('php://input');
        $data = json_decode($raw ?: '[]', true);

        return is_array($data) ? $data : [];
    }
}
