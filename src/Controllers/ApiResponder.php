<?php

declare(strict_types=1);

namespace App\Controllers;

final class ApiResponder
{
    public static function json(int $statusCode, array $payload): never
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function error(int $statusCode, string $code, string $message, array $fields = []): never
    {
        self::json($statusCode, [
            'error' => [
                'code' => $code,
                'message' => $message,
                'fields' => empty($fields) ? new \stdClass() : $fields,
            ],
        ]);
    }
}