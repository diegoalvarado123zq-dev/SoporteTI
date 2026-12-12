<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/** Error de validacion o regla de negocio con codigo y campos para la API. */
class ValidationException extends RuntimeException
{
    /** @param array<string,string> $fields */
    public function __construct(
        public readonly string $errorCode,
        string $message,
        public readonly array $fields = [],
        public readonly int $status = 422,
    ) {
        parent::__construct($message);
    }
}
