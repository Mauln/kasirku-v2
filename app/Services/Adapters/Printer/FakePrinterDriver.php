<?php

declare(strict_types=1);

namespace App\Services\Adapters\Printer;

use App\Contracts\PrinterDriver;

class FakePrinterDriver implements PrinterDriver
{
    /**
     * @var array<int, array{data: array<string, mixed>, format: string}>
     */
    private array $jobs = [];

    private int $testPrintCount = 0;

    /**
     * @param  array<string, mixed>  $data
     */
    public function print(array $data, string $format = '58mm'): bool
    {
        $this->jobs[] = [
            'data' => $data,
            'format' => $format,
        ];

        return true;
    }

    public function testPrint(): bool
    {
        $this->testPrintCount++;

        return true;
    }

    /**
     * @return array<int, array{data: array<string, mixed>, format: string}>
     */
    public function jobs(): array
    {
        return $this->jobs;
    }

    public function testPrintCount(): int
    {
        return $this->testPrintCount;
    }

    public function reset(): void
    {
        $this->jobs = [];
        $this->testPrintCount = 0;
    }
}
