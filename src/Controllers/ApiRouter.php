<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\ApiAuth;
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
        private readonly ApiAuth $auth,
    ) {}

    public function despachar(string $metodo, string $ruta): void
    {
        if (!$this->auth->verificar()) {
            ApiResponder::error(401, $this->auth->codigoError(), $this->auth->mensajeError());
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
            $this->validarFiltrosTickets();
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

    /**
     * Valida los parametros de GET /tickets antes de tocar la base de datos.
     * Rechaza valores fuera de catalogo, paginacion invalida y parametros
     * desconocidos con 422, para que nunca lleguen a una consulta SQL.
     * Las fechas (desde/hasta) no existen hoy como filtros en el repositorio;
     * si llegan, se validan como fecha real y se reportan como no soportadas.
     */
    private function validarFiltrosTickets(): void
    {
        $permitidos = ['estado', 'prioridad', 'tecnico', 'q', 'page', 'per_page', 'desde', 'hasta', 'fecha_desde', 'fecha_hasta'];
        $errores = [];
        foreach (array_keys($_GET) as $clave) {
            if (!in_array((string) $clave, $permitidos, true)) {
                $errores[(string) $clave] = 'Parametro no permitido.';
            }
        }
        $estado = $this->query('estado');
        if ($estado !== '' && !in_array($estado, TicketService::ESTADOS, true)) {
            $errores['estado'] = 'Estados permitidos: ABIERTO, EN CURSO, CERRADO.';
        }
        $prioridad = $this->query('prioridad');
        if ($prioridad !== '' && !in_array($prioridad, TicketService::PRIORIDADES, true)) {
            $errores['prioridad'] = 'Prioridades permitidas: Alta, Media, Baja.';
        }
        $tecnico = $this->query('tecnico');
        if ($tecnico !== '' && (preg_match('/^\d+$/', $tecnico) !== 1 || (int) $tecnico <= 0)) {
            $errores['tecnico'] = 'El tecnico debe ser un id entero positivo.';
        }
        if ($this->query('page') !== '' && preg_match('/^\d+$/', $this->query('page')) !== 1) {
            $errores['page'] = 'La pagina debe ser un entero positivo.';
        }
        $perPage = $this->query('per_page');
        if ($perPage !== '' && (preg_match('/^\d+$/', $perPage) !== 1 || (int) $perPage < 1 || (int) $perPage > 50)) {
            $errores['per_page'] = 'El tamano de pagina debe estar entre 1 y 50.';
        }
        if (mb_strlen($this->query('q')) > 100) {
            $errores['q'] = 'La busqueda no puede superar 100 caracteres.';
        }
        foreach (['desde', 'hasta', 'fecha_desde', 'fecha_hasta'] as $campoFecha) {
            $valor = $this->query($campoFecha);
            if ($valor !== '') {
                $fecha = \DateTimeImmutable::createFromFormat('Y-m-d', $valor);
                if ($fecha === false || $fecha->format('Y-m-d') !== $valor) {
                    $errores[$campoFecha] = 'La fecha debe tener formato Y-m-d y ser valida.';
                } else {
                    $errores[$campoFecha] = 'Filtro de fecha no soportado en esta version.';
                }
            }
        }
        if ($errores !== []) {
            throw new ValidationException('VALIDACION', 'Parametros de consulta invalidos.', $errores, 422);
        }
    }

    private function query(string $key, string $default = ''): string
    {
        $valor = $_GET[$key] ?? $default;

        return is_string($valor) ? trim($valor) : $default;
    }

    /**
     * Decodifica el cuerpo JSON. Un JSON malformado devuelve 400
     * (JSON_INVALIDO); un JSON valido pero con campos incorrectos lo
     * resuelve el servicio con 422. Un cuerpo vacio se trata como []
     * para que la validacion de campos responda 422, no 400.
     *
     * @return array<string,mixed>
     */
    private function body(): array
    {
        $raw = file_get_contents('php://input');
        $raw = is_string($raw) ? trim($raw) : '';
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($data)) {
            throw new ValidationException('JSON_INVALIDO', 'El cuerpo de la solicitud no es JSON valido.', [], 400);
        }

        return $data;
    }
}
