<?php

declare(strict_types=1);

namespace App\Controllers;

/** Respuestas JSON uniformes. Nunca expone trazas ni errores SQL. */
final class ApiResponder
{
    public static function json(int $status, mixed $payload): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string,string> $fields */
    public static function error(int $status, string $code, string $message, array $fields = []): void
    {
        self::json($status, [
            'error' => [
                'code' => $code,
                'message' => $message,
                'fields' => (object) $fields,
            ],
        ]);
    }
}
