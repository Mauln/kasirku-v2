<?php

declare(strict_types=1);

namespace App\Contracts;

interface StorageDriver
{
    public function put(string $path, string $content): bool;

    public function get(string $path): ?string;

    public function delete(string $path): bool;

    public function url(string $path): string;
}
