<?php

declare(strict_types=1);

namespace App\Services\Adapters\Printer;

use App\Contracts\PrinterDriver;
use Illuminate\Support\Facades\Log;

class LogPrinterDriver implements PrinterDriver
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function print(array $data, string $format = '58mm'): bool
    {
        Log::info('[PRINTER_LOG] Print job queued', [
            'format' => $format,
            'keys' => array_keys($data),
        ]);

        return true;
    }

    public function testPrint(): bool
    {
        Log::info('[PRINTER_LOG] Test print executed');

        return true;
    }
}
