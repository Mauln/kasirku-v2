<?php

declare(strict_types=1);

namespace App\Services\Adapters\Error;

use App\Contracts\ErrorReporter;
use Throwable;

class FakeErrorReporter implements ErrorReporter
{
    /**
     * @var array<int, array{message: string, class: string, context: array<string, mixed>}>
     */
    private array $reported = [];

    /**
     * @param  array<string, mixed>  $context
     */
    public function report(Throwable $exception, array $context = []): void
    {
        $this->reported[] = [
            'message' => $exception->getMessage(),
            'class' => $exception::class,
            'context' => $context,
        ];
    }

    /**
     * @return array<int, array{message: string, class: string, context: array<string, mixed>}>
     */
    public function reported(): array
    {
        return $this->reported;
    }

    public function reset(): void
    {
        $this->reported = [];
    }
}
