<?php

declare(strict_types=1);

namespace App\Exceptions;

use RuntimeException;

class ProductionGuardException extends RuntimeException
{
    /**
     * @param  array<int, array{rule: int, env_key: string, message: string, expected: string}>  $violations
     */
    public function __construct(
        private readonly array $violations,
        string $message = 'Production guard validation failed.',
    ) {
        parent::__construct($message, 500);
    }

    /**
     * @return array<int, array{rule: int, env_key: string, message: string, expected: string}>
     */
    public function violations(): array
    {
        return $this->violations;
    }
}
