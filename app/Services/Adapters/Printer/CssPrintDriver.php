<?php

declare(strict_types=1);

namespace App\Services\Adapters\Printer;

use App\Contracts\PrinterDriver;
use Illuminate\Support\Facades\Log;

class CssPrintDriver implements PrinterDriver
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function print(array $data, string $format = '58mm'): bool
    {
        Log::info('[PRINTER_CSS_FALLBACK] Browser CSS @media print fallback requested', [
            'format' => $format,
            'order_number' => $data['order_number'] ?? null,
        ]);

        return true;
    }

    public function testPrint(): bool
    {
        Log::info('[PRINTER_CSS_FALLBACK] Test print fallback triggered');

        return true;
    }
}
