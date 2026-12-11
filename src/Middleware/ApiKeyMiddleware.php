<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Controllers\ApiResponder;

final class ApiKeyMiddleware
{
    public static function assert(string $expectedApiKey): void
    {
        $headers = function_exists('getallheaders') ? getallheaders() : [];
        $normalized = array_change_key_case($headers, CASE_LOWER);
        $apiKey = $normalized['x-api-key'] ?? ($_SERVER['HTTP_X_API_KEY'] ?? '');

        if (!hash_equals($expectedApiKey, (string) $apiKey)) {
            ApiResponder::error(401, 'UNAUTHORIZED', 'API Key faltante o invalida.');
        }
    }
}