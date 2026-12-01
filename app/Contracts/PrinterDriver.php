<?php

declare(strict_types=1);

namespace App\Contracts;

interface PrinterDriver
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function print(array $data, string $format = '58mm'): bool;

    public function testPrint(): bool;
}
