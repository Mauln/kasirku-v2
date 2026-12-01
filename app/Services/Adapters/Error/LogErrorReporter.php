<?php

declare(strict_types=1);

namespace App\Services\Adapters\Error;

use App\Contracts\ErrorReporter;
use Illuminate\Support\Facades\Log;
use Throwable;

class LogErrorReporter implements ErrorReporter
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function report(Throwable $exception, array $context = []): void
    {
        Log::error('[ERROR_TRACKER] '.$exception->getMessage(), [
            'exception' => $exception::class,
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'context' => $context,
        ]);
    }
}
