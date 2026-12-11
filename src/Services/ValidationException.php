<?php

declare(strict_types=1);

namespace App\Services;

use RuntimeException;

final class ValidationException extends RuntimeException
{
    public function __construct(
        private readonly array $fields,
        private readonly int $status = 422,
        private readonly string $errorCode = 'VALIDATION_ERROR',
        string $message = 'Datos de entrada invalidos.'
    ) {
        parent::__construct($message);
    }

    public function fields(): array
    {
        return $this->fields;
    }

    public function statusCode(): int
    {
        return $this->status;
    }

    public function errorCode(): string
    {
        return $this->errorCode;
    }
}