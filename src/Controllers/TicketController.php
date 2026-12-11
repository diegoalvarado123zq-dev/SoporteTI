<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Services\TicketService;
use App\Services\ValidationException;
use RuntimeException;

final class TicketController
{
    public function __construct(private readonly TicketService $service)
    {
    }

    public function index(array $query): void
    {
        try {
            $result = $this->service->listar($query);
            ApiResponder::json(200, $result);
        } catch (ValidationException $e) {
            ApiResponder::error($e->statusCode(), $e->errorCode(), $e->getMessage(), $e->fields());
        }
    }

    public function show(string $numero): void
    {
        try {
            $ticket = $this->service->obtenerDetalle($numero);
            ApiResponder::json(200, ['data' => $ticket]);
        } catch (ValidationException $e) {
            ApiResponder::error($e->statusCode(), $e->errorCode(), $e->getMessage(), $e->fields());
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'TICKET_NO_ENCONTRADO') {
                ApiResponder::error(404, 'TICKET_NOT_FOUND', 'Ticket no encontrado.', ['numero' => $numero]);
            }
            throw $e;
        }
    }

    public function store(): void
    {
        $body = $this->readJsonBody();
        if ($body === null) {
            ApiResponder::error(400, 'INVALID_JSON', 'El cuerpo de la solicitud debe ser JSON valido.');
        }

        try {
            $ticket = $this->service->crear($body);
            ApiResponder::json(201, ['data' => $ticket]);
        } catch (ValidationException $e) {
            ApiResponder::error($e->statusCode(), $e->errorCode(), $e->getMessage(), $e->fields());
        }
    }

    public function changeEstado(string $numero): void
    {
        $body = $this->readJsonBody();
        if ($body === null) {
            ApiResponder::error(400, 'INVALID_JSON', 'El cuerpo de la solicitud debe ser JSON valido.');
        }

        try {
            $ticket = $this->service->cambiarEstado($numero, $body);
            ApiResponder::json(200, ['data' => $ticket]);
        } catch (ValidationException $e) {
            ApiResponder::error($e->statusCode(), $e->errorCode(), $e->getMessage(), $e->fields());
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'TICKET_NO_ENCONTRADO') {
                ApiResponder::error(404, 'TICKET_NOT_FOUND', 'Ticket no encontrado.', ['numero' => $numero]);
            }
            throw $e;
        }
    }

    public function changeTecnico(string $numero): void
    {
        $body = $this->readJsonBody();
        if ($body === null) {
            ApiResponder::error(400, 'INVALID_JSON', 'El cuerpo de la solicitud debe ser JSON valido.');
        }

        try {
            $ticket = $this->service->reasignarTecnico($numero, $body);
            ApiResponder::json(200, ['data' => $ticket]);
        } catch (ValidationException $e) {
            ApiResponder::error($e->statusCode(), $e->errorCode(), $e->getMessage(), $e->fields());
        } catch (RuntimeException $e) {
            if ($e->getMessage() === 'TICKET_NO_ENCONTRADO') {
                ApiResponder::error(404, 'TICKET_NOT_FOUND', 'Ticket no encontrado.', ['numero' => $numero]);
            }
            throw $e;
        }
    }

    private function readJsonBody(): ?array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        return $decoded;
    }
}